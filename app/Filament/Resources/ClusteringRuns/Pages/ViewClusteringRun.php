<?php

namespace App\Filament\Resources\ClusteringRuns\Pages;

use App\Enums\RunStatus;
use App\Filament\Resources\ClusteringRuns\ClusteringRunResource;
use App\Filament\Widgets\SilhouetteByKChart;
use App\Models\ClusteringRun;
use Filament\Resources\Pages\ViewRecord;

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

    protected function getHeaderWidgets(): array
    {
        if (! $this->sudahSelesai()) {
            return [];
        }

        return [
            SilhouetteByKChart::make(['runId' => $this->record->id]),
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
