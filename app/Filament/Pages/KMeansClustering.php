<?php

namespace App\Filament\Pages;

use App\Enums\AiErrorCode;
use App\Enums\AnalysisUnit;
use App\Enums\RunStatus;
use App\Enums\WorkloadFeature;
use App\Jobs\RunClusteringJob;
use App\Models\ClusteringRun;
use App\Models\DailyWorkload;
use App\Services\Ai\DatasetBuilder;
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
 * Halaman K-Means Clustering (FEAT-09 bagian b dan c).
 */
class KMeansClustering extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cpu-chip';

    protected static string|UnitEnum|null $navigationGroup = 'Artificial Intelligence';

    protected static ?string $navigationLabel = 'K-Means Clustering';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.k-means-clustering';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $setting = app(SettingsRepository::class)->current();

        $this->form->fill([
            'dari' => DailyWorkload::query()->min('work_date'),
            'sampai' => DailyWorkload::query()->max('work_date'),
            'unit' => AnalysisUnit::Daily->value,
            'fitur' => array_map(fn ($f) => $f->value, WorkloadFeature::cases()),
            'kecualikan_tidak_lengkap' => true,
            'target_persen' => $setting->target_utilization_bp / 100,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Parameter Analisis')->schema([
                DatePicker::make('dari')->label('Dari tanggal')->required()->live(),
                DatePicker::make('sampai')->label('Sampai tanggal')->required()->live(),
                Radio::make('unit')
                    ->label('Unit analisis')
                    ->options([AnalysisUnit::Daily->value => 'Harian (disarankan)'])
                    ->default(AnalysisUnit::Daily->value)
                    ->required(),
                CheckboxList::make('fitur')
                    ->label('Fitur')
                    ->options(collect(WorkloadFeature::cases())->mapWithKeys(fn ($f) => [$f->value => $f->label()])->all())
                    ->minItems(2)
                    ->required()
                    ->live(),
                Toggle::make('kecualikan_tidak_lengkap')->label('Kecualikan hari tanpa catatan')->default(true)->live(),
                TextInput::make('target_persen')->label('Target utilisasi (%)')->numeric()->minValue(50)->maxValue(100)->required(),
                Placeholder::make('jumlah_titik')
                    ->label('Titik data valid')
                    ->content(fn (): string => $this->teksJumlahTitik()),
            ])->columns(2),
            Actions::make([
                Action::make('jalankan')
                    ->label('Jalankan K-Means')
                    ->color('primary')
                    ->disabled(fn (): bool => $this->tombolNonaktif())
                    ->requiresConfirmation()
                    ->modalDescription(fn (): string => $this->teksKonfirmasi())
                    ->action(fn () => $this->jalankan()),
            ]),
        ])->statePath('data');
    }

    public function jalankan(): void
    {
        $state = $this->form->getState();
        $dari = CarbonImmutable::parse($state['dari']);
        $sampai = CarbonImmutable::parse($state['sampai']);
        $unit = AnalysisUnit::from($state['unit']);

        $run = ClusteringRun::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => auth()->id(),
            'status' => RunStatus::Queued,
            'unit' => $unit,
            'date_from' => $dari->toDateString(),
            'date_to' => $sampai->toDateString(),
            'exclude_incomplete' => (bool) $state['kecualikan_tidak_lengkap'],
            'requested_features' => $state['fitur'],
            'random_state' => 42,
            'n_init' => 10,
            'settings_snapshot' => $this->snapshotPengaturan((float) $state['target_persen']),
        ]);

        RunClusteringJob::dispatch($run->id);

        Notification::make()->title('Run K-Means dimasukkan ke antrian')->success()->send();
    }

    /** @return array<string, mixed> */
    public function runTerakhir(): ?array
    {
        $run = ClusteringRun::query()->latest('id')->first();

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
            'silhouette' => $run->silhouette !== null ? number_format($run->silhouette, 3, ',', '') : null,
            'kualitas' => $run->quality_flag,
            'gagal' => $run->status === RunStatus::Failed,
            'pesan' => $run->error_code instanceof AiErrorCode ? $run->error_code->message() : null,
        ];
    }

    public function sedangBerjalan(): bool
    {
        return ClusteringRun::query()
            ->whereIn('status', [RunStatus::Queued->value, RunStatus::Running->value])
            ->exists();
    }

    public function adaDataBeban(): bool
    {
        return DailyWorkload::query()->exists();
    }

    private function tombolNonaktif(): bool
    {
        if ($this->sedangBerjalan()) {
            return true;
        }

        return $this->jumlahTitik() < AnalysisUnit::Daily->minPoints();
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
        $state = $this->data ?? [];
        $n = $this->jumlahTitik();

        return "Jalankan K-Means atas {$n} titik (".($state['dari'] ?? '-').' – '.($state['sampai'] ?? '-').').';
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
