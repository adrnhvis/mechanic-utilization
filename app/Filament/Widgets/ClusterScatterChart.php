<?php

namespace App\Filament\Widgets;

use App\Models\ClusteringResult;
use App\Models\ClusteringRun;
use Filament\Widgets\ChartWidget;

/**
 * Scatter hari per cluster untuk satu run (FEAT-10 bagian c, komponen 2). Sumbu dipilih dari pasangan fitur yang dipakai run.
 */
class ClusterScatterChart extends ChartWidget
{
    protected ?string $heading = 'Sebaran hari per cluster';

    public ?int $runId = null;

    protected int|string|array $columnSpan = 'full';

    /** @var array<string, string> label enum → warna hex */
    private const HEX = [
        'gray' => '#9ca3af',
        'success' => '#22c55e',
        'info' => '#3b82f6',
        'warning' => '#f59e0b',
        'danger' => '#dc2626',
    ];

    protected function getType(): string
    {
        return 'scatter';
    }

    /** @return array<string, string> kunci "i-j" → teks sumbu */
    protected function getFilters(): ?array
    {
        $fitur = $this->run()?->used_features ?? [];
        $filter = [];

        foreach ($fitur as $i => $sumbuX) {
            foreach ($fitur as $j => $sumbuY) {
                if ($i !== $j) {
                    $filter["{$i}-{$j}"] = "{$sumbuX} vs {$sumbuY}";
                }
            }
        }

        return $filter;
    }

    protected function getOptions(): array
    {
        $indeks = $this->indeksSumbu();

        return [
            'scales' => [
                'x' => ['title' => ['display' => true, 'text' => $this->namaFitur($indeks[0] ?? 0)]],
                'y' => ['title' => ['display' => true, 'text' => $this->namaFitur($indeks[1] ?? 1)]],
            ],
        ];
    }

    protected function getData(): array
    {
        $run = $this->run();

        if ($run === null || count($run->used_features ?? []) < 2) {
            return ['datasets' => [], 'labels' => []];
        }

        [$ix, $iy] = $this->indeksSumbu();

        $datasets = [];
        $centroids = $run->centroids()->orderBy('label_rank')->get();

        foreach ($centroids as $centroid) {
            $warna = self::HEX[$centroid->label->color()] ?? '#9ca3af';

            $titik = ClusteringResult::query()
                ->where('clustering_centroid_id', $centroid->id)
                ->where('is_outlier', false)
                ->get()
                ->map(fn ($r): array => ['x' => $r->feature_values[$ix] ?? null, 'y' => $r->feature_values[$iy] ?? null, 'periode' => $r->period_key])
                ->all();

            $datasets[] = [
                'label' => $centroid->label->label(),
                'data' => $titik,
                'backgroundColor' => $warna,
                'borderColor' => $warna,
                'pointRadius' => 4,
            ];

            $outlier = ClusteringResult::query()
                ->where('clustering_centroid_id', $centroid->id)
                ->where('is_outlier', true)
                ->get()
                ->map(fn ($r): array => ['x' => $r->feature_values[$ix] ?? null, 'y' => $r->feature_values[$iy] ?? null])
                ->all();

            if ($outlier !== []) {
                $datasets[] = [
                    'label' => $centroid->label->label().' (outlier)',
                    'data' => $outlier,
                    'backgroundColor' => $warna,
                    'borderColor' => $warna,
                    'pointStyle' => 'triangle',
                    'pointRadius' => 6,
                ];
            }
        }

        $datasets[] = [
            'label' => 'Centroid',
            'data' => $centroids->map(fn ($c): array => [
                'x' => $c->centroid_raw[$ix] ?? null,
                'y' => $c->centroid_raw[$iy] ?? null,
            ])->all(),
            'borderColor' => '#ffffff',
            'backgroundColor' => '#ffffff',
            'pointStyle' => 'crossRot',
            'pointRadius' => 9,
            'showLine' => false,
        ];

        return ['datasets' => $datasets, 'labels' => []];
    }

    private function run(): ?ClusteringRun
    {
        return $this->runId === null ? null : ClusteringRun::query()->find($this->runId);
    }

    /** @return array{0: int, 1: int} */
    private function indeksSumbu(): array
    {
        $pilihan = $this->filter ?? '0-1';
        [$ix, $iy] = array_map('intval', explode('-', (string) $pilihan) + [1 => 1]);

        return [$ix, $iy];
    }

    private function namaFitur(int $indeks): string
    {
        $fitur = $this->run()?->used_features ?? [];

        return $fitur[$indeks] ?? '';
    }
}
