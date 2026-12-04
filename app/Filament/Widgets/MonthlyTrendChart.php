<?php

namespace App\Filament\Widgets;

use App\Services\Metrics\MetricsService;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Tren utilisasi per bulan dalam tahun terpilih (FEAT-08 bagian c, komponen 10).
 * Hanya bulan yang punya hari Covered. Angka dari MetricsService::breakdown (Full Year).
 */
class MonthlyTrendChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected ?string $heading = 'Tren Utilisasi Bulanan';

    protected int|string|array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $year = (int) ($this->pageFilters['year'] ?? now()->year);

        $baris = app(MetricsService::class)->forPeriod($year, null)['breakdown'];

        return [
            'datasets' => [[
                'label' => 'Utilisasi (%)',
                'data' => array_map(
                    fn (array $r): float => round(($r['utilization_bp'] ?? 0) / 100, 1),
                    $baris,
                ),
                'backgroundColor' => '#facc15',
            ]],
            'labels' => array_column($baris, 'label'),
        ];
    }
}
