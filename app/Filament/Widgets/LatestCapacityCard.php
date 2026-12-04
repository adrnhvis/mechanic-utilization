<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Schema;

/**
 * Rekomendasi Kapasitas Terakhir (FEAT-08 komponen 13). Sampai FEAT-09 ada, tampil empty state.
 * Aman terhadap tabel yang belum dibuat: tidak membaca clustering_runs jika tabelnya belum ada.
 */
class LatestCapacityCard extends Widget
{
    protected string $view = 'filament.widgets.latest-capacity-card';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $adaTabel = Schema::hasTable('clustering_runs');

        return [
            'adaRun' => false,
            'tabelSiap' => $adaTabel,
        ];
    }
}
