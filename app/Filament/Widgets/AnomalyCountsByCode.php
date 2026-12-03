<?php

namespace App\Filament\Widgets;

use App\Enums\AnomalyCode;
use App\Enums\Severity;
use App\Filament\Resources\Anomalies\AnomalyResource;
use App\Models\Anomaly;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Tujuh kartu jumlah anomali per kode dari import aktif (FEAT-06 bagian c).
 * Klik kartu membuka Anomali Data dengan filter kode tersebut.
 */
class AnomalyCountsByCode extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $jumlah = Anomaly::query()
            ->whereHas('import', fn ($q) => $q->where('is_active', true))
            ->get()
            ->groupBy(fn (Anomaly $a): string => $a->code->value)
            ->map->count();

        return collect(AnomalyCode::cases())
            ->map(function (AnomalyCode $kode) use ($jumlah): Stat {
                $n = (int) ($jumlah[$kode->value] ?? 0);
                $warna = $n === 0 ? 'success' : ($kode->severity() === Severity::Error ? 'danger' : 'warning');

                $stat = Stat::make($kode->label(), $n === 0 ? '0 — OK' : (string) $n)
                    ->color($warna)
                    ->url(AnomalyResource::urlFor(code: $kode->value));

                return $stat;
            })
            ->all();
    }
}
