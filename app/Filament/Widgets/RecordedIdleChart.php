<?php

namespace App\Filament\Widgets;

use App\Services\Metrics\MetricsService;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Recorded vs Idle dalam periode (FEAT-08 bagian c, komponen 11).
 * Idle = Billed − Recorded, dibatasi nol. Jika Recorded melebihi Billed, bagian Recorded dipotong ke Billed.
 */
class RecordedIdleChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected ?string $heading = 'Recorded vs Idle';

    protected int|string|array $columnSpan = 1;

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $year = (int) ($this->pageFilters['year'] ?? now()->year);
        $month = isset($this->pageFilters['month']) && $this->pageFilters['month'] !== '' ? (int) $this->pageFilters['month'] : null;

        $m = app(MetricsService::class)->forPeriod($year, $month);
        $billed = (int) $m['billed_minutes'];
        $recorded = min((int) $m['recorded_minutes'], $billed);
        $idle = max(0, $billed - $recorded);

        return [
            'datasets' => [[
                'data' => [round($recorded / 60, 2), round($idle / 60, 2)],
                'backgroundColor' => ['#16a34a', '#6b7280'],
            ]],
            'labels' => ['Recorded (jam)', 'Idle (jam)'],
        ];
    }
}
