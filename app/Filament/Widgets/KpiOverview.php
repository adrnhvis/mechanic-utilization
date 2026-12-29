<?php

namespace App\Filament\Widgets;

use App\Services\Metrics\MetricsService;
use App\Support\Format;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Empat kartu ringkasan jam kerja (FEAT-08 bagian c, komponen 2). Semua angka dari MetricsService; widget hanya memformat.
 */
class KpiOverview extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected function getStats(): array
    {
        $year = (int) ($this->pageFilters['year'] ?? now()->year);
        $month = isset($this->pageFilters['month']) && $this->pageFilters['month'] !== '' ? (int) $this->pageFilters['month'] : null;

        $m = app(MetricsService::class)->forPeriod($year, $month);

        $idle = $m['idle_minutes'];

        return [
            Stat::make('Jam Kontrak', Format::hours($m['billed_minutes']).' jam')
                ->description('batas jam yang ditagihkan periode ini')
                ->color('gray')
                ->extraAttributes(['title' => 'Total jam kontrak (Billed) pada periode']),
            Stat::make('Jam Kerja Tercatat', Format::hours($m['recorded_minutes']).' jam')
                ->description($idle < 0
                    ? 'melebihi kontrak '.Format::hours(abs($idle)).' jam'
                    : 'sisa '.Format::hours($idle).' jam dari kontrak')
                ->color($idle < 0 ? 'danger' : 'gray')
                ->extraAttributes(['title' => 'Total jam kerja yang tercatat (Recorded)']),
            Stat::make('Utilisasi', Format::percent($m['utilization_bp']))
                ->description('jam kerja ÷ jam kontrak')
                ->color($this->warnaUtilisasi($m['utilization_bp']))
                ->extraAttributes(['title' => 'Jam kerja tercatat ÷ jam kontrak']),
            Stat::make('Efisiensi', Format::percent($m['efficiency_bp']))
                ->description(Format::hours($m['std_hours_earned_minutes']).' jam standar dari '.Format::hours($m['actual_block_minutes']).' jam aktual')
                ->color('gray')
                ->extraAttributes(['title' => 'Jam standar ÷ jam aktual pekerjaan']),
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
