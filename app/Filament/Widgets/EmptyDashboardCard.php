<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Imports\ImportResource;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

/**
 * Empty state global (FEAT-08 AC-08-7): periode tanpa data.
 */
class EmptyDashboardCard extends Widget
{
    use InteractsWithPageFilters;

    protected string $view = 'filament.widgets.empty-dashboard-card';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $bln = isset($this->pageFilters['month']) && $this->pageFilters['month'] !== '' ? $bulan[(int) $this->pageFilters['month'] - 1] : null;
        $periode = $bln === null ? 'tahun '.($this->pageFilters['year'] ?? now()->year) : $bln.' '.($this->pageFilters['year'] ?? now()->year);

        return [
            'periode' => $periode,
            'urlImport' => ImportResource::getUrl('create'),
        ];
    }
}
