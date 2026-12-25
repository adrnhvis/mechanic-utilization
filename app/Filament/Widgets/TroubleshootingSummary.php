<?php

namespace App\Filament\Widgets;

use App\Services\Metrics\MetricsService;
use App\Support\Format;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

/**
 * Troubleshooting vs Standar (FEAT-08 bagian c). T/S diambil dari Activity Type yang mengandung
 * "troubleshoot" pada work log. Validasi supervisor atas T/S melebihi standar belum tersedia di data impor.
 */
class TroubleshootingSummary extends Widget
{
    use InteractsWithPageFilters;

    protected string $view = 'filament.widgets.troubleshooting-summary';

    protected int|string|array $columnSpan = 1;

    protected function getViewData(): array
    {
        $year = (int) ($this->pageFilters['year'] ?? now()->year);
        $month = isset($this->pageFilters['month']) && $this->pageFilters['month'] !== '' ? (int) $this->pageFilters['month'] : null;

        $m = app(MetricsService::class)->forPeriod($year, $month);

        return [
            'baris' => [
                ['Total pekerjaan T/S', (string) $m['ts_count']],
                ['Standar T/S', Format::hours($m['ts_standard_minutes'], 'jam')],
                ['Total jam T/S', Format::hours($m['ts_minutes'], 'jam')],
                ['Rata-rata durasi aktual T/S', Format::hours($m['ts_avg_minutes'], 'jam')],
                ['T/S durasi ≤ standar', (string) $m['ts_within_count']],
                ['T/S > standar (perlu validasi)', (string) $m['ts_over_count']],
            ],
            'catatan' => 'Validasi supervisor untuk T/S melebihi standar belum tersedia dari data impor.',
        ];
    }
}
