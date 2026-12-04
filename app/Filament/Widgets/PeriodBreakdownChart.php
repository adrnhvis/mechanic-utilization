<?php

namespace App\Filament\Widgets;

use App\Services\Metrics\MetricsService;
use App\Services\Settings\SettingsRepository;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Weekly View (bulan terpilih) atau Monthly Trend (Full Year) sebagai grafik (FEAT-08 bagian c, komponen 8).
 * Bar = utilisasi per periode; line = target utilisasi dari settings. Angka dari MetricsService::breakdown.
 */
class PeriodBreakdownChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected int|string|array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'bar';
    }

    public function getHeading(): ?string
    {
        return $this->pageFilters['month'] ?? null ? 'Utilisasi per Minggu' : 'Utilisasi per Bulan';
    }

    protected function getData(): array
    {
        $year = (int) ($this->pageFilters['year'] ?? now()->year);
        $month = isset($this->pageFilters['month']) && $this->pageFilters['month'] !== '' ? (int) $this->pageFilters['month'] : null;

        $m = app(MetricsService::class)->forPeriod($year, $month);
        $baris = $m['breakdown'];
        $targetBp = (int) (app(SettingsRepository::class)->current()['target_utilization_bp'] ?? 8000);
        $target = round($targetBp / 100, 1);

        return [
            'datasets' => [
                [
                    'label' => 'Utilisasi (%)',
                    'data' => array_map(fn (array $r): float => round(($r['utilization_bp'] ?? 0) / 100, 1), $baris),
                    'backgroundColor' => '#facc15',
                ],
                [
                    'type' => 'line',
                    'label' => 'Target (%)',
                    'data' => array_fill(0, count($baris), $target),
                    'borderColor' => '#dc2626',
                    'borderDash' => [6, 4],
                    'pointRadius' => 0,
                    'fill' => false,
                ],
            ],
            'labels' => array_map(
                fn (array $r): string => $r['range'] ? $r['label'].' ('.$r['range'].')' : $r['label'],
                $baris,
            ),
        ];
    }
}
