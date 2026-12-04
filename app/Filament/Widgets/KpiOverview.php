<?php

namespace App\Filament\Widgets;

use App\Services\Metrics\MetricsService;
use App\Support\Format;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Enam kartu KPI (FEAT-08 bagian c, komponen 2). Semua angka dari MetricsService; widget hanya memformat.
 */
class KpiOverview extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected function getStats(): array
    {
        $year = (int) ($this->pageFilters['year'] ?? now()->year);
        $month = isset($this->pageFilters['month']) && $this->pageFilters['month'] !== '' ? (int) $this->pageFilters['month'] : null;

        $m = app(MetricsService::class)->forPeriod($year, $month);

        $utilisasi = Format::percent($m['utilization_bp']);
        $efisiensi = Format::percent($m['efficiency_bp']);
        $vstDefault = Format::percent($m['default_vst_share_bp']);
        $idle = $m['idle_minutes'];

        return [
            Stat::make('Overall Utilization', $utilisasi)
                ->description('dari '.Format::hours($m['billed_minutes']).' jam ditagihkan')
                ->color($this->warnaUtilisasi($m['utilization_bp']))
                ->extraAttributes(['title' => 'Recorded ÷ Billed']),
            Stat::make('Overall Efficiency', $efisiensi)
                ->description('VST dari Default: '.$vstDefault)
                ->color(($m['default_vst_share_bp'] ?? 0) > 3000 ? 'warning' : 'gray')
                ->extraAttributes(['title' => 'Σ VST efektif ÷ Σ jam aktual blok']),
            Stat::make('Recorded Hours', Format::hours($m['recorded_minutes']).' jam')
                ->description('termasuk jam tanpa MO')
                ->extraAttributes(['title' => 'Σ durasi work log valid']),
            Stat::make('Nilai Recorded Hours', Format::rupiah($m['value_recorded_rupiah']))
                ->description('tarif per mekanik-jam dari kontrak')
                ->extraAttributes(['title' => 'Recorded × Fee ÷ jam kontrak per minggu']),
            Stat::make('Job Done %', Format::percent($m['job_done_bp']))
                ->description($m['active_mo_count'].' MO aktif · '.$m['mo_done'].' selesai')
                ->extraAttributes(['title' => 'MO Done (as-of akhir periode) ÷ MO aktif']),
            Stat::make($idle < 0 ? 'Over Contract' : 'Idle Hours', Format::hours(abs($idle)).' jam')
                ->description($idle < 0 ? 'melebihi kontrak' : 'dari kontrak yang ditagihkan')
                ->color($idle < 0 ? 'danger' : 'gray')
                ->extraAttributes(['title' => 'Billed − Recorded']),
        ];
    }

    /** Merah di bawah 60%, kuning 60–85%, hijau di atas 85%. Ambang tetap (FEAT-08 bagian c). */
    private function warnaUtilisasi(?int $bp): string
    {
        if ($bp === null) {
            return 'gray';
        }

        return match (true) {
            $bp < 6000 => 'danger',
            $bp <= 8500 => 'warning',
            default => 'success',
        };
    }
}
