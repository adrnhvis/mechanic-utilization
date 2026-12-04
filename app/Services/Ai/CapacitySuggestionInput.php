<?php

namespace App\Services\Ai;

use App\Enums\WorkloadFeature;
use App\Models\ClusteringRun;
use App\Models\DailyWorkload;
use Carbon\CarbonImmutable;

/**
 * Menyusun fitur satuan asli untuk saran kapasitas (FEAT-10 bagian c, komponen 8).
 * Mode A: rata-rata harian dari daily_workloads pada rentang. Mode B: input pengguna, fitur lain = median anggota run.
 */
final class CapacitySuggestionInput
{
    /** @return array<string, float>|null null bila rentang tidak punya data */
    public function dariRentang(CarbonImmutable $dari, CarbonImmutable $sampai): ?array
    {
        $hari = DailyWorkload::query()
            ->whereDate('work_date', '>=', $dari->toDateString())
            ->whereDate('work_date', '<=', $sampai->toDateString())
            ->where('has_data', true)
            ->get();

        if ($hari->isEmpty()) {
            return null;
        }

        $fitur = [];
        foreach (WorkloadFeature::cases() as $f) {
            $fitur[$f->value] = round((float) $hari->avg($f->column()), 4);
        }

        return $fitur;
    }

    /**
     * @return array<string, float>
     */
    public function dariInputManual(ClusteringRun $run, int $moAktif, float $vstJam, int $backlog): array
    {
        $fitur = $this->medianAnggota($run);
        $fitur['active_mo_count'] = (float) $moAktif;
        $fitur['vst_demand_minutes'] = round($vstJam * 60, 4);
        $fitur['backlog_pending_mo'] = (float) $backlog;

        return $fitur;
    }

    /** @return array<string, float> median setiap fitur yang dipakai run, dari titik hasil */
    public function medianAnggota(ClusteringRun $run): array
    {
        $dipakai = $run->used_features ?? [];
        $baris = $run->results()->get();
        $median = [];

        foreach ($dipakai as $i => $nama) {
            $nilai = $baris->map(fn ($r): float => (float) $r->feature_values[$i])->sort()->values()->all();
            $n = count($nilai);
            $median[$nama] = $n === 0 ? 0.0 : ($n % 2 === 1 ? $nilai[intdiv($n, 2)] : ($nilai[$n / 2 - 1] + $nilai[$n / 2]) / 2);
        }

        return $median;
    }
}
