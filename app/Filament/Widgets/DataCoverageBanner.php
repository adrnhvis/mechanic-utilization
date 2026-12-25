<?php

namespace App\Filament\Widgets;

use App\Services\Metrics\MetricsService;
use App\Services\Metrics\PeriodResolver;
use App\Services\Settings\SettingsRepository;
use Carbon\CarbonImmutable;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

/**
 * Banner cakupan data (FEAT-08 bagian c, komponen 1).
 * Menampilkan periode, basis hari, D, rentang data, dan peringatan hari tanpa catatan.
 */
class DataCoverageBanner extends Widget
{
    use InteractsWithPageFilters;

    protected string $view = 'filament.widgets.data-coverage-banner';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $year = (int) ($this->pageFilters['year'] ?? now()->year);
        $month = isset($this->pageFilters['month']) && $this->pageFilters['month'] !== '' ? (int) $this->pageFilters['month'] : null;

        $m = app(MetricsService::class)->forPeriod($year, $month);
        $period = $m['period'];
        $basis = app(SettingsRepository::class)->current()->day_basis->value === 'calendar' ? 'Calendar' : 'Covered';

        $hilang = $m['missing_days'];
        $daftar = collect($hilang)->take(5)->map(fn (string $t): string => CarbonImmutable::parse($t)->format('j M'))->implode(', ');
        if (count($hilang) > 5) {
            $daftar .= ', …';
        }

        $rentang = '-';
        $ranges = app(PeriodResolver::class)->dateRanges($year, $month);
        if ($ranges !== []) {
            $awal = $ranges[0]['start'];
            $akhir = $ranges[count($ranges) - 1]['end'];
            $rentang = $awal->isSameDay($akhir)
                ? $awal->format('j M')
                : $awal->format('j M').'–'.$akhir->format('j M');
        }

        return [
            'teks' => sprintf(
                '%s · Basis %s · %d hari · data %s',
                $period['label'],
                $basis,
                $m['days'],
                $rentang,
            ),
            'peringatan' => count($hilang) > 0
                ? sprintf('Data tidak lengkap: %d hari tanpa catatan (%s)', count($hilang), $daftar)
                : null,
        ];
    }
}
