<?php

namespace App\Filament\Widgets;

use App\Services\Metrics\MetricsService;
use App\Support\Format;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

/**
 * Weekly View (bulan terpilih) atau Monthly Trend (Full Year). Angka dari MetricsService (FEAT-08 komponen 7).
 */
class PeriodBreakdownTable extends Widget
{
    use InteractsWithPageFilters;

    protected string $view = 'filament.widgets.period-breakdown-table';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $year = (int) ($this->pageFilters['year'] ?? now()->year);
        $month = isset($this->pageFilters['month']) && $this->pageFilters['month'] !== '' ? (int) $this->pageFilters['month'] : null;

        $m = app(MetricsService::class)->forPeriod($year, $month);
        $rows = collect($m['breakdown'])->map(fn (array $r): array => [
            $r['range'] ? $r['label'].' ('.$r['range'].')' : $r['label'],
            (string) $r['days'],
            Format::hours($r['billed_minutes'], 'jam'),
            Format::hours($r['recorded_minutes'], 'jam'),
            Format::percent($r['utilization_bp']),
            Format::rupiah($r['fee_rupiah']),
        ])->all();

        return [
            'judul' => $month === null ? 'Monthly Trend' : 'Weekly View',
            'baris' => $rows,
            'total' => [
                'Total',
                (string) $m['days'],
                Format::hours($m['billed_minutes'], 'jam'),
                Format::hours($m['recorded_minutes'], 'jam'),
                Format::percent($m['utilization_bp']),
                Format::rupiah($m['fee_period_rupiah']),
            ],
        ];
    }
}
