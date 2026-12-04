<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Anomalies\AnomalyResource;
use App\Services\Metrics\MetricsService;
use App\Services\Settings\SettingsRepository;
use App\Support\Format;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

/**
 * Billing & Hours Summary (FEAT-08 bagian c, komponen 3). Tabel Metrik | Nilai.
 */
class BillingSummaryTable extends Widget
{
    use InteractsWithPageFilters;

    protected string $view = 'filament.widgets.billing-summary-table';

    protected int|string|array $columnSpan = 1;

    protected function getViewData(): array
    {
        $year = (int) ($this->pageFilters['year'] ?? now()->year);
        $month = isset($this->pageFilters['month']) && $this->pageFilters['month'] !== '' ? (int) $this->pageFilters['month'] : null;

        $m = app(MetricsService::class)->forPeriod($year, $month);
        $setting = app(SettingsRepository::class)->current();
        $idle = $m['idle_minutes'];
        $batas = $setting->minutes_per_shift / 60;
        $pelanggaran = (int) $m['exceeds_shift_count'];

        $baris = [
            ['Hari dalam periode (D)', (string) $m['days']],
            ['Minggu dalam periode', number_format($m['weeks'], 2, ',', '.')],
            ['Jam kontrak per minggu', Format::hours($m['contract_minutes_per_week'], 'jam')],
            ['Fee kontrak periode', Format::rupiah($m['fee_period_rupiah'])],
            ['Billed Hours', Format::hours($m['billed_minutes'], 'jam')],
            ['Tarif per mekanik-jam', Format::rupiah($m['rate_per_mechanic_hour_rupiah'])],
            ['Recorded Hours', Format::hours($m['recorded_minutes'], 'jam')],
            ['Nilai Recorded Hours', Format::rupiah($m['value_recorded_rupiah'])],
            [$idle < 0 ? 'Over Contract' : 'Idle Hours', Format::hours(abs($idle), 'jam')],
            ['Utilization', Format::percent($m['utilization_bp'])],
        ];

        return [
            'baris' => $baris,
            'batasJam' => number_format($batas, 0, ',', '.'),
            'pelanggaran' => $pelanggaran,
            'urlPelanggaran' => AnomalyResource::urlFor(code: 'EXCEEDS_MAX_SHIFT_HOURS', year: $year, month: $month),
        ];
    }
}
