<?php

namespace App\Filament\Pages;

use App\Enums\AiErrorCode;
use App\Enums\AnalysisUnit;
use App\Enums\ClusteringEngine;
use App\Enums\RunStatus;
use App\Enums\WorkloadFeature;
use App\Jobs\RunClusteringJob;
use App\Models\ClusteringRun;
use App\Models\DailyWorkload;
use App\Services\Ai\DatasetBuilder;
use App\Services\Ai\KMeansRunnerException;
use App\Services\Ai\PhpKMeansRunner;
use App\Services\Settings\SettingsRepository;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * K-Means dengan mesin PHP dan pemilihan k manual. Pengguna lebih dulu melihat perbandingan
 * kandidat k (inersia + silhouette), lalu memilih sendiri nilai k untuk run final.
 */
class KMeansManual extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cpu-chip';

    protected static string|UnitEnum|null $navigationGroup = 'Artificial Intelligence';

    protected static ?string $navigationLabel = 'K-Means Clustering';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'K-Means Clustering · Pilih k Sendiri';

    protected string $view = 'filament.pages.k-means-manual';

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** @var list<array{k: int, silhouette: float, inertia: float}> */
    public array $perbandingan = [];

    /** Sidik jari parameter saat perbandingan dihitung; mendeteksi parameter yang berubah. */
    public ?string $perbandinganUntuk = null;

    public function mount(): void
    {
        $setting = app(SettingsRepository::class)->current();

        $this->form->fill([
            'dari' => DailyWorkload::query()->min('work_date'),
            'sampai' => DailyWorkload::query()->max('work_date'),
            'unit' => AnalysisUnit::Daily->value,
            'fitur' => array_map(fn (WorkloadFeature $f): string => $f->value, WorkloadFeature::cases()),
            'kecualikan_tidak_lengkap' => true,
            'target_persen' => $setting->target_utilization_bp / 100,
            'k_manual' => null,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('1. Parameter Analisis')->schema([
                DatePicker::make('dari')->label('Dari tanggal')->required()->live(),
                DatePicker::make('sampai')->label('Sampai tanggal')->required()->live(),
                Radio::make('unit')
                    ->label('Unit analisis')
                    ->options([AnalysisUnit::Daily->value => 'Harian (disarankan)'])
                    ->default(AnalysisUnit::Daily->value)
                    ->required(),
                CheckboxList::make('fitur')
                    ->label('Fitur')
                    ->options(collect(WorkloadFeature::cases())->mapWithKeys(fn (WorkloadFeature $f): array => [$f->value => $f->label()])->all())
                    ->minItems(2)
                    ->required()
                    ->live(),
                Toggle::make('kecualikan_tidak_lengkap')
                    ->label('Kecualikan hari tanpa catatan')
                    ->default(true)
                    ->live(),
                TextInput::make('target_persen')->label('Target utilisasi (%)')->numeric()->minValue(50)->maxValue(100)->required(),
                Placeholder::make('jumlah_titik')
                    ->label('Titik data valid')
                    ->content(fn (): string => $this->teksJumlahTitik()),
            ])->columns(2),
            Actions::make([
                Action::make('bandingkan')
                    ->label('Hitung Perbandingan k')
                    ->icon('heroicon-o-table-cells')
                    ->color('gray')
                    ->disabled(fn (): bool => $this->sedangBerjalan())
                    ->action(fn () => $this->hitungPerbandingan()),
            ]),
            Section::make('2. Pilih k')
                ->description('Tabel ini membandingkan kandidat k. Aplikasi tidak memilih pemenang otomatis: putuskan sendiri memakai panduan docs/revisi/panduan-pemilihan-k.md.')
                ->schema([
                    Placeholder::make('tabel_k')
                        ->hiddenLabel()
                        ->content(fn () => view('filament.pages.partials.tabel-k', [
                            'perbandingan' => $this->perbandingan,
                            'basi' => $this->perbandinganBasi(),
                        ])),
                    Radio::make('k_manual')
                        ->label('Nilai k yang dipakai untuk run final')
                        ->options(fn (): array => $this->opsiK())
                        ->visible(fn (): bool => $this->perbandingan !== [])
                        ->live(),
                ]),
            Actions::make([
                Action::make('jalankan')
                    ->label('Jalankan K-Means dengan k Terpilih')
                    ->color('primary')
                    ->disabled(fn (): bool => $this->perbandingan === [] || $this->perbandinganBasi() || $this->sedangBerjalan())
                    ->requiresConfirmation()
                    ->modalDescription(fn (): string => $this->teksKonfirmasi())
                    ->action(fn () => $this->jalankan()),
            ]),
        ])->statePath('data');
    }

    public function hitungPerbandingan(): void
    {
        $state = $this->form->getState();

        try {
            [$titik, $fitur] = $this->dataset($state);

            $hasil = app(PhpKMeansRunner::class)->compare(
                $titik,
                $fitur,
                kMin: 2,
                kMax: min(5, max(2, count($titik) - 1)),
                randomState: 42,
                nInit: 5,
            );
        } catch (KMeansRunnerException $galat) {
            $this->perbandingan = [];
            $this->perbandinganUntuk = null;
            Notification::make()->title($galat->errorCode->message())->body($galat->getMessage())->danger()->send();

            return;
        } catch (\Throwable $galat) {
            $this->perbandingan = [];
            $this->perbandinganUntuk = null;
            Notification::make()->title('Perbandingan gagal dihitung')->body($galat->getMessage())->danger()->send();

            return;
        }

        $this->perbandingan = $hasil['k_scores'];
        $this->perbandinganUntuk = $this->sidikJari($state);
        $this->data['k_manual'] = null;

        Notification::make()
            ->title('Perbandingan k siap')
            ->body(count($hasil['k_scores']).' kandidat k dihitung dari '.$hasil['n_points'].' titik. Pilih satu nilai k.')
            ->success()
            ->send();
    }

    public function jalankan(): void
    {
        $state = $this->form->getState();

        if ($this->perbandingan === [] || $this->perbandinganUntuk !== $this->sidikJari($state)) {
            Notification::make()->title('Parameter berubah')->body('Hitung ulang perbandingan k sebelum menjalankan.')->warning()->send();

            return;
        }

        $k = (int) ($state['k_manual'] ?? 0);
        $pilihan = array_column($this->perbandingan, 'k');

        if (! in_array($k, $pilihan, true)) {
            Notification::make()->title('Pilih nilai k lebih dulu')->warning()->send();

            return;
        }

        $run = ClusteringRun::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => auth()->id(),
            'status' => RunStatus::Queued,
            'unit' => AnalysisUnit::from($state['unit']),
            'engine' => ClusteringEngine::Php,
            'date_from' => CarbonImmutable::parse($state['dari'])->toDateString(),
            'date_to' => CarbonImmutable::parse($state['sampai'])->toDateString(),
            'exclude_incomplete' => (bool) $state['kecualikan_tidak_lengkap'],
            'requested_features' => array_values($state['fitur']),
            'requested_k' => $k,
            'random_state' => 42,
            'n_init' => 10,
            'settings_snapshot' => $this->snapshotPengaturan((float) $state['target_persen']),
        ]);

        RunClusteringJob::dispatch($run->id);

        $this->perbandingan = [];
        $this->perbandinganUntuk = null;
        $this->data['k_manual'] = null;

        Notification::make()
            ->title("Run #{$run->id} dimasukkan ke antrian")
            ->body("K-Means PHP dijalankan dengan k = {$k}.")
            ->success()
            ->send();
    }

    /** @return array<string, mixed>|null */
    public function runTerakhir(): ?array
    {
        $run = ClusteringRun::query()->where('engine', ClusteringEngine::Php->value)->latest('id')->first();

        if ($run === null) {
            return null;
        }

        return [
            'id' => $run->id,
            'status' => $run->status->label(),
            'status_nilai' => $run->status->value,
            'mulai' => $run->started_at?->format('d M Y H:i'),
            'durasi' => $run->duration_ms !== null ? round($run->duration_ms / 1000, 1).' detik' : null,
            'selesai' => $run->status === RunStatus::Completed,
            'k' => $run->selected_k,
            'diminta' => $run->requested_k,
            'silhouette' => $run->silhouette !== null ? number_format($run->silhouette, 3, ',', '') : null,
            'alasan' => $run->selectionReasonLabel(),
            'kualitas' => $run->quality_flag,
            'gagal' => $run->status === RunStatus::Failed,
            'pesan' => $run->error_code?->message(),
            'url' => $run->status === RunStatus::Completed ? route('filament.admin.resources.clustering-runs.view', $run) : null,
        ];
    }

    public function sedangBerjalan(): bool
    {
        return ClusteringRun::query()
            ->where('engine', ClusteringEngine::Php->value)
            ->whereIn('status', [RunStatus::Queued->value, RunStatus::Running->value])
            ->where('created_at', '>=', now()->subMinutes(10))
            ->exists();
    }

    public function adaDataBeban(): bool
    {
        return DailyWorkload::query()->exists();
    }

    public function perbandinganBasi(): bool
    {
        return $this->perbandingan !== [] && $this->perbandinganUntuk !== $this->sidikJari($this->data ?? []);
    }

    /** @return array<int, string> */
    private function opsiK(): array
    {
        $opsi = [];
        foreach ($this->perbandingan as $baris) {
            $opsi[$baris['k']] = 'k = '.$baris['k']
                .' · silhouette '.number_format($baris['silhouette'], 3, ',', '')
                .' · inersia '.number_format($baris['inertia'], 1, ',', '.');
        }

        return $opsi;
    }

    /**
     * Dataset hanya memuat fitur yang dicentang, sesuai urutan pilihan pengguna.
     *
     * @param  array<string, mixed>  $state
     * @return array{0: list<array{id: string, values: list<float>}>, 1: list<string>}
     */
    private function dataset(array $state): array
    {
        $semua = array_map(fn (WorkloadFeature $f): string => $f->value, WorkloadFeature::cases());
        $dipilih = array_values(array_filter(
            (array) ($state['fitur'] ?? []),
            fn (string $nama): bool => in_array($nama, $semua, true),
        ));

        if (count($dipilih) < 2) {
            throw new \InvalidArgumentException('Pilih minimal dua fitur.');
        }

        $kolom = array_map(fn (string $nama): int => array_search($nama, $semua, true), $dipilih);

        $titik = app(DatasetBuilder::class)->build(
            CarbonImmutable::parse($state['dari']),
            CarbonImmutable::parse($state['sampai']),
            (bool) ($state['kecualikan_tidak_lengkap'] ?? true),
        );

        $minimum = AnalysisUnit::Daily->minPoints();
        if (count($titik) < $minimum) {
            throw new KMeansRunnerException(
                AiErrorCode::InsufficientData,
                'Titik data '.count($titik).' kurang dari minimal '.$minimum,
            );
        }

        return [
            array_map(fn (array $t): array => [
                'id' => $t['id'],
                'values' => array_map(fn (int $i): float => (float) $t['values'][$i], $kolom),
            ], $titik),
            $dipilih,
        ];
    }

    /** @param  array<string, mixed>  $state */
    private function sidikJari(array $state): string
    {
        $fitur = array_values((array) ($state['fitur'] ?? []));
        sort($fitur);

        return md5((string) json_encode([
            'dari' => (string) ($state['dari'] ?? ''),
            'sampai' => (string) ($state['sampai'] ?? ''),
            'fitur' => $fitur,
            'exclude' => (bool) ($state['kecualikan_tidak_lengkap'] ?? true),
            'target' => (string) ($state['target_persen'] ?? ''),
        ]));
    }

    private function jumlahTitik(): int
    {
        $state = $this->data ?? [];
        if (empty($state['dari']) || empty($state['sampai'])) {
            return 0;
        }

        return app(DatasetBuilder::class)->count(
            CarbonImmutable::parse($state['dari']),
            CarbonImmutable::parse($state['sampai']),
            (bool) ($state['kecualikan_tidak_lengkap'] ?? true),
        );
    }

    private function teksJumlahTitik(): string
    {
        $n = $this->jumlahTitik();
        $minimum = AnalysisUnit::Daily->minPoints();

        return $n >= $minimum
            ? "{$n} hari (minimal {$minimum})"
            : "{$n} hari, kurang dari minimal {$minimum}";
    }

    private function teksKonfirmasi(): string
    {
        $k = (int) ($this->data['k_manual'] ?? 0);

        if ($this->perbandinganBasi()) {
            return 'Parameter berubah. Hitung ulang perbandingan k terlebih dahulu.';
        }

        return "Jalankan K-Means PHP dengan k = {$k}. Hasil disimpan sebagai run baru.";
    }

    /** @return array<string, int> */
    private function snapshotPengaturan(float $targetPersen): array
    {
        $s = app(SettingsRepository::class)->current();

        return [
            'mechanics_per_shift' => (int) $s->mechanics_per_shift,
            'minutes_per_shift' => (int) $s->minutes_per_shift,
            'shifts_per_day' => (int) $s->shifts_per_day,
            'target_utilization_bp' => (int) round($targetPersen * 100),
            'default_vst_minutes' => (int) $s->default_vst_minutes,
        ];
    }
}
