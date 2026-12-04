<?php

namespace App\Filament\Widgets;

use App\Services\Metrics\MetricsService;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Status MO per akhir periode: Done dan rincian Pending (FEAT-08 bagian c, komponen 6).
 */
class WorkOrderStatusChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected ?string $heading = 'Status MO';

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
        $p = $m['mo_pending_breakdown'];

        return [
            'datasets' => [[
                'data' => [$m['mo_done'], $p['waiting_part'], $p['move_job'], $p['hand_over'], $p['no_keyword']],
                'backgroundColor' => ['#16a34a', '#dc2626', '#ea580c', '#ca8a04', '#6b7280'],
            ]],
            'labels' => ['Done', 'Waiting Part', 'Move Job', 'Hand Over', 'Belum Ada Status'],
        ];
    }
}
