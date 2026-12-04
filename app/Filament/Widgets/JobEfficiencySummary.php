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
            ['MO aktif', (string) $m['active_mo_count']],
            ['MO Done / Pending (per '.$m['period']['end']->format('j M').')', $m['mo_done'].' / '.$m['mo_pending']],
            ['Rata-rata MO selesai per hari', $m['done_per_day'] === null ? '—' : number_format($m['done_per_day'], 2, ',', '.')],
            ['Rata-rata jam per MO', Format::hours($m['avg_minutes_per_mo'], 'jam')],
        ];

        $pending = $m['mo_pending_breakdown'];

        return [
            'baris' => $baris,
            'pending' => [
                'Waiting Part' => $pending['waiting_part'],
                'Move Job' => $pending['move_job'],
                'Hand Over' => $pending['hand_over'],
                'Belum Ada Status' => $pending['no_keyword'],
            ],
            'catatan' => 'Panel T/S vs Standar tersedia di Fase 2.',
        ];
    }
}
