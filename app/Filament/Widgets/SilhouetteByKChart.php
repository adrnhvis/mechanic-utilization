<?php

namespace App\Filament\Widgets;

use App\Models\ClusteringKScore;
use Filament\Widgets\ChartWidget;

/**
 * Silhouette per k untuk satu run (FEAT-10 bagian c, komponen 3). Garis putus-putus di 0,25 = ambang lemah.
 */
class SilhouetteByKChart extends ChartWidget
{
    protected ?string $heading = 'Silhouette per k';

    public ?int $runId = null;

    protected int|string|array $columnSpan = 1;

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => ['min' => 0, 'max' => 1, 'title' => ['display' => true, 'text' => 'Silhouette']],
                'x' => ['title' => ['display' => true, 'text' => 'k']],
            ],
        ];
    }

    protected function getData(): array
    {
        $skor = ClusteringKScore::query()
            ->where('clustering_run_id', $this->runId)
            ->orderBy('k')
            ->get();

        $labels = $skor->pluck('k')->map(fn ($k): string => (string) $k)->all();
        $nilai = $skor->pluck('silhouette')->map(fn ($s): float => round((float) $s, 4))->all();
        $radius = $skor->map(fn ($s): int => $s->is_selected ? 7 : 3)->all();

        return [
            'datasets' => [
                [
                    'label' => 'Silhouette',
                    'data' => $nilai,
                    'borderColor' => '#facc15',
                    'backgroundColor' => '#facc15',
                    'pointRadius' => $radius,
                ],
                [
                    'label' => 'Ambang lemah (0,25)',
                    'data' => array_fill(0, count($labels), 0.25),
                    'borderColor' => '#dc2626',
                    'borderDash' => [6, 4],
                    'pointRadius' => 0,
                    'fill' => false,
                ],
            ],
            'labels' => $labels,
        ];
    }
}
