<?php

namespace App\Filament\Widgets;

use App\Services\Metrics\MetricsService;
use App\Support\Format;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

/**
 * Utilisasi & Efisiensi Mekanik (FEAT-08 bagian c, komponen 11). Utilisasi per mekanik memakai
 * shift tercatat sebagai penyebut, sehingga tidak sebanding dengan tabel per shift.
 */
class MechanicPerformanceTable extends Widget
{
    use InteractsWithPageFilters;

    protected string $view = 'filament.widgets.mechanic-performance-table';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $year = (int) ($this->pageFilters['year'] ?? now()->year);
        $month = isset($this->pageFilters['month']) && $this->pageFilters['month'] !== '' ? (int) $this->pageFilters['month'] : null;

        $m = app(MetricsService::class)->forPeriod($year, $month);

        $baris = collect($m['per_mechanic'])->map(fn (array $r): array => [
            ($r['code'].' - '.$r['name']).($r['is_registered'] ? '' : ' (Tidak terdaftar)'),
            (string) $r['shifts_worked'],
            Format::hours($r['capacity_minutes'], 'jam'),
            Format::hours($r['recorded_minutes'], 'jam'),
            Format::percent($r['utilization_bp']),
            Format::percent($r['efficiency_bp']),
        ])->all();

        return ['baris' => $baris];
    }
}
