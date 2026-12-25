<?php

namespace App\Filament\Widgets;

use App\Enums\RunStatus;
use App\Filament\Pages\KMeansManual;
use App\Filament\Resources\ClusteringRuns\ClusteringRunResource;
use App\Models\ClusteringRun;
use App\Services\Ai\RunProfilePresenter;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Schema;

/**
 * Rekomendasi Kapasitas Terakhir (FEAT-08 komponen 13, FEAT-10): menampilkan run K-Means
 * selesai terbaru beserta ringkasan saran kapasitas per cluster.
 * Aman terhadap tabel yang belum dibuat: tidak membaca clustering_runs jika tabelnya belum ada.
 */
class LatestCapacityCard extends Widget
{
    protected string $view = 'filament.widgets.latest-capacity-card';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $adaTabel = Schema::hasTable('clustering_runs');
        $run = null;
        $saran = [];

        if ($adaTabel) {
            $run = ClusteringRun::query()
                ->where('status', RunStatus::Completed)
                ->latest('finished_at')
                ->latest('id')
                ->first();

            if ($run !== null) {
                $saran = collect(app(RunProfilePresenter::class)->kartuRekomendasi($run))
                    ->map(fn (array $s): array => [
                        'label' => $s['label']->label(),
                        'mekanik_per_hari' => $s['mekanik_per_hari'],
                        'mekanik_per_shift' => $s['mekanik_per_shift'],
                        'keterangan' => $s['teks_selisih'],
                    ])
                    ->all();
            }
        }

        return [
            'adaRun' => $run !== null,
            'tabelSiap' => $adaTabel,
            'run' => $run,
            'saran' => $saran,
            'urlLihat' => $run !== null ? ClusteringRunResource::getUrl('view', ['record' => $run]) : null,
            'urlKMeans' => KMeansManual::getUrl(),
        ];
    }
}
