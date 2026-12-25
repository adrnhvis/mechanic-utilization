<?php

namespace App\Filament\Widgets;

use App\Services\Metrics\MetricsService;
use App\Support\Format;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

/**
 * Job Efficiency vs Volvo Standard Retail (FEAT-08 bagian c, komponen 5). Angka dari MetricsService.
 */
class JobEfficiencySummary extends Widget
{
    use InteractsWithPageFilters;

    protected string $view = 'filament.widgets.job-efficiency-summary';

    protected int|string|array $columnSpan = 1;

    protected function getViewData(): array
    {
        $year = (int) ($this->pageFilters['year'] ?? now()->year);
        $month = isset($this->pageFilters['month']) && $this->pageFilters['month'] !== '' ? (int) $this->pageFilters['month'] : null;

        $m = app(MetricsService::class)->forPeriod($year, $month);

        $baris = [
            ['Jumlah blok valid', (string) $m['block_count']],
            ['Std Hours Earned', Format::hours($m['std_hours_earned_minutes'], 'jam')],
            ['Jam aktual blok', Format::hours($m['actual_block_minutes'], 'jam')],
            ['Overall Efficiency', Format::percent($m['efficiency_bp'])],
            ['VST dari Default', Format::percent($m['default_vst_share_bp'])],
        ];

        return [
            'baris' => $baris,
        ];
    }
}
