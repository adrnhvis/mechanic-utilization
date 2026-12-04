<?php

namespace App\Filament\Resources\ClusteringRuns\Pages;

use App\Enums\RunStatus;
use App\Filament\Resources\ClusteringRuns\ClusteringRunResource;
use App\Filament\Widgets\ClusterScatterChart;
use App\Filament\Widgets\SilhouetteByKChart;
use App\Jobs\RunClusteringJob;
use App\Models\ClusteringRun;
use App\Services\Ai\CapacitySuggestionInput;
use App\Services\Ai\NearestCentroidMatcher;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Str;

/**
 * Hasil satu run K-Means (FEAT-10 bagian c, view). Section hasil disembunyikan untuk run gagal atau berjalan.
 */
class ViewClusteringRun extends ViewRecord
{
    protected static string $resource = ClusteringRunResource::class;

    protected string $view = 'filament.resources.clustering-runs.view';

    public function getTitle(): string
    {
        return 'Run #'.$this->record->id;
    }

    protected function getHeaderActions(): array
    {
        if (! $this->sudahSelesai()) {
            return [];
        }

        return [
            Action::make('jalankanUlang')
                ->label('Jalankan Ulang')
                ->color('gray')
                ->disabled(fn (): bool => ClusteringRun::query()
                    ->whereIn('status', [RunStatus::Queued->value, RunStatus::Running->value])
                    ->exists())
                ->requiresConfirmation()
                ->modalDescription('Run baru dengan parameter yang sama akan masuk antrean. Hasil run ini tidak berubah.')
                ->action(function (): void {
                    $asal = $this->record;

                    $baru = ClusteringRun::query()->create([
                        'uuid' => (string) Str::uuid(),
                        'user_id' => auth()->id(),
                        'status' => RunStatus::Queued,
                        'unit' => $asal->unit,
                        'date_from' => $asal->date_from,
                        'date_to' => $asal->date_to,
                        'exclude_incomplete' => $asal->exclude_incomplete,
                        'requested_features' => $asal->requested_features,
                        'random_state' => $asal->random_state,
                        'n_init' => $asal->n_init,
                        'settings_snapshot' => $asal->settings_snapshot,
                    ]);

                    RunClusteringJob::dispatch($baru->id);

                    Notification::make()->title("Run #{$baru->id} dimasukkan ke antrean")->success()->send();
                }),
            Action::make('saranKapasitas')
                ->label('Saran Kapasitas Periode Baru')
                ->color('gray')
                ->modalHeading('Saran Kapasitas Periode Baru')
                ->modalDescription('Estimasi deskriptif dari pola historis. Hasil tidak disimpan dan bukan prediksi pasti. Fitur yang tidak diisi (mode manual) memakai median anggota run.')
                ->modalSubmitActionLabel('Hitung')
                ->form([
                    Radio::make('mode')
                        ->label('Sumber beban')
                        ->options([
                            'periode' => 'Pilih periode terimport',
                            'manual' => 'Masukkan perkiraan beban',
                        ])
                        ->default('periode')
                        ->live()
                        ->required(),
                    DatePicker::make('dari')->label('Dari')->native(false)
                        ->visible(fn ($get): bool => $get('mode') === 'periode')
                        ->required(fn ($get): bool => $get('mode') === 'periode'),
                    DatePicker::make('sampai')->label('Sampai')->native(false)
                        ->visible(fn ($get): bool => $get('mode') === 'periode')
                        ->required(fn ($get): bool => $get('mode') === 'periode'),
                    TextInput::make('mo_aktif')->label('Jumlah MO aktif per hari')->integer()->minValue(0)
                        ->visible(fn ($get): bool => $get('mode') === 'manual')
                        ->required(fn ($get): bool => $get('mode') === 'manual'),
                    TextInput::make('vst_jam')->label('Total VST per hari (jam)')->numeric()->minValue(0)
                        ->visible(fn ($get): bool => $get('mode') === 'manual')
                        ->required(fn ($get): bool => $get('mode') === 'manual'),
                    TextInput::make('backlog')->label('Backlog MO Pending')->integer()->minValue(0)
                        ->visible(fn ($get): bool => $get('mode') === 'manual')
                        ->required(fn ($get): bool => $get('mode') === 'manual'),
                ])
                ->action(function (array $data): void {
                    $input = app(CapacitySuggestionInput::class);
                    $run = $this->record;

                    $fitur = $data['mode'] === 'periode'
                        ? $input->dariRentang(CarbonImmutable::parse($data['dari']), CarbonImmutable::parse($data['sampai']))
                        : $input->dariInputManual($run, (int) $data['mo_aktif'], (float) $data['vst_jam'], (int) $data['backlog']);

                    if ($fitur === null) {
                        Notification::make()->title('Tidak ada data harian pada rentang itu.')->danger()->send();

                        return;
                    }

                    $saran = app(NearestCentroidMatcher::class)->match($run, $fitur, $input->medianAnggota($run));

                    $pesan = "Cluster terdekat: {$saran->label->label()} · jarak {$saran->jarak}"
                        ." · mekanik per shift {$saran->mekanikPerShift} (selisih kontrak {$saran->gapVsContract})"
                        ." · risiko keterlambatan {$saran->risiko}";

                    Notification::make()
                        ->title('Hasil saran kapasitas')
                        ->body($pesan.($saran->diLuarJangkauan ? ' · PERINGATAN: di luar jangkauan data historis.' : '').' Estimasi deskriptif, tidak disimpan.')
                        ->warning($saran->diLuarJangkauan)
                        ->success(! $saran->diLuarJangkauan)
                        ->persistent()
                        ->send();
                }),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        if (! $this->sudahSelesai()) {
            return [];
        }

        return [
            SilhouetteByKChart::make(['runId' => $this->record->id]),
            ClusterScatterChart::make(['runId' => $this->record->id]),
        ];
    }

    public function sudahSelesai(): bool
    {
        return $this->record->status === RunStatus::Completed;
    }

    public function gagal(): bool
    {
        return $this->record->status === RunStatus::Failed;
    }

    /** Kapasitas efektif satu mekanik per hari (menit) dari snapshot run: H × S × U*. */
    private function kapasitasMenit(): int
    {
        $s = $this->record->settings_snapshot ?? [];

        return intdiv(
            (int) ($s['minutes_per_shift'] ?? 480) * (int) ($s['shifts_per_day'] ?? 3) * (int) ($s['target_utilization_bp'] ?? 8000),
            10000,
        );
    }

    /** @return list<array<string, mixed>> */
    public function kartuRekomendasi(): array
    {
        return $this->record->centroids()->orderBy('label_rank')->get()->map(function ($c): array {
            $selisih = (int) $c->gap_vs_contract;

            return [
                'label' => $c->label,
                'vst_rata' => round($c->mean_vst_demand_minutes / 60, 2),
                'backlog_rata' => round($c->mean_backlog_vst_minutes / 60, 2),
                'kebutuhan_jam' => round($c->need_minutes / 60, 2),
                'kapasitas_jam' => round($this->kapasitasMenit() / 60, 2),
                'shift' => (int) ($this->record->settings_snapshot['shifts_per_day'] ?? 3),
                'mekanik_per_hari' => $c->mechanics_per_day_needed,
                'mekanik_per_shift' => $c->mechanics_per_shift_needed,
                'kontrak' => $c->contract_mechanics_per_shift,
                'selisih' => $selisih,
                'teks_selisih' => match (true) {
                    $selisih > 0 => "Kurang {$selisih} mekanik/shift",
                    $selisih === 0 => 'Sesuai kontrak',
                    default => 'Lebih '.abs($selisih).' mekanik/shift',
                },
                'warna_selisih' => match (true) {
                    $selisih > 0 => 'danger',
                    $selisih === 0 => 'success',
                    default => 'gray',
                },
            ];
        })->all();
    }

    /** @return list<array<string, mixed>> */
    public function profilCluster(): array
    {
        /** @var ClusteringRun $run */
        $run = $this->record;

        return $run->centroids()->orderBy('label_rank')->get()->map(function ($c): array {
            $raw = $c->centroid_raw;
            $fitur = $this->record->used_features ?? [];
            $rataan = [];
            foreach ($fitur as $i => $nama) {
                $rataan[] = ['nama' => $nama, 'nilai' => $raw[$i] ?? null];
            }

            return [
                'label' => $c->label,
                'anggota' => $c->member_count,
                'persen' => $this->record->n_points > 0 ? round(100 * $c->member_count / $this->record->n_points) : 0,
                'rataan' => $rataan,
                'tersensor_persen' => round($c->censored_share_bp / 100, 1),
                'vst_default_persen' => round($c->default_vst_share_bp / 100, 1),
                'peringatan_default' => $c->default_vst_share_bp > 3000,
            ];
        })->all();
    }
}
