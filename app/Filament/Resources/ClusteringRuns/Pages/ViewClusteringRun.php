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
