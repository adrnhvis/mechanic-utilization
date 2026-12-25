<?php

namespace App\Filament\Widgets;

use App\Services\Metrics\MetricsService;
use App\Support\Format;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

/**
 * Ringkasan penyelesaian MO (FEAT-08 bagian c). Angka dari MetricsService.
 */
class WorkOrderSummary extends Widget
{
    use InteractsWithPageFilters;

    protected string $view = 'filament.widgets.work-order-summary';

    protected int|string|array $columnSpan = 1;

    protected function getViewData(): array
    {
        $year = (int) ($this->pageFilters['year'] ?? now()->year);
        $month = isset($this->pageFilters['month']) && $this->pageFilters['month'] !== '' ? (int) $this->pageFilters['month'] : null;

        $m = app(MetricsService::class)->forPeriod($year, $month);
        $pending = $m['mo_pending_breakdown'];

        return [
            'baris' => [
                ['Total MO dikerjakan', (string) $m['active_mo_count']],
                ['MO selesai', (string) $m['mo_done']],
                ['MO belum selesai', (string) $m['mo_pending']],
                ['Rata-rata MO selesai per hari', $m['done_per_day'] === null ? '-' : number_format($m['done_per_day'], 2, ',', '.')],
                ['Rata-rata durasi penyelesaian per MO', Format::hours($m['avg_minutes_per_mo'], 'jam')],
            ],
            'pending' => [
                'Waiting Part' => $pending['waiting_part'],
                'Move Job' => $pending['move_job'],
                'Hand Over' => $pending['hand_over'],
                'Belum Ada Status' => $pending['no_keyword'],
            ],
            'akhir' => $m['period']['end']->format('j M Y'),
        ];
    }
}
