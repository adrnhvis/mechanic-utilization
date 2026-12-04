<?php

namespace App\Filament\Widgets;

use App\Services\Metrics\MetricsService;
use App\Support\Format;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

/**
 * Analisis per shift (FEAT-08 bagian c, komponen 9). Angka dari MetricsService.
 */
class ShiftAnalysisTable extends Widget
{
    use InteractsWithPageFilters;

    protected string $view = 'filament.widgets.shift-analysis-table';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $year = (int) ($this->pageFilters['year'] ?? now()->year);
        $month = isset($this->pageFilters['month']) && $this->pageFilters['month'] !== '' ? (int) $this->pageFilters['month'] : null;

        $m = app(MetricsService::class)->forPeriod($year, $month);
        $label = ['morning' => 'S1 Morning', 'evening' => 'S2 Evening', 'overnight' => 'S3 Overnight'];

        $baris = [];
        $totalRekam = 0;
        $totalTagih = 0;
        foreach ($m['per_shift'] as $kunci => $s) {
            $baris[] = [
                $label[$kunci],
                $s['billed'] > 0 ? Format::hours($s['billed'], 'jam') : '-',
                Format::hours($s['recorded'], 'jam'),
                Format::percent($s['utilization_bp']),
                Format::hours($s['waiting_travel'], 'jam'),
            ];
            $totalRekam += $s['recorded'];
            $totalTagih += $s['billed'];
        }
        $baris[] = [
            'Total',
            Format::hours($totalTagih, 'jam'),
            Format::hours($totalRekam, 'jam'),
            Format::percent($totalTagih > 0 ? (int) round(10000 * $totalRekam / $totalTagih) : null),
            Format::hours(array_sum(array_column($m['per_shift'], 'waiting_travel')), 'jam'),
        ];

        return ['baris' => $baris];
    }
}
