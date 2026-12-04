<?php

namespace App\Services\Ai;

use App\Enums\WorkloadFeature;
use App\Models\DailyWorkload;
use Carbon\CarbonImmutable;

/**
 * Membangun titik data K-Means dari daily_workloads (FEAT-09 bagian d). Unit harian saja; mingguan ditunda.
 */
final class DatasetBuilder
{
    /**
     * @return list<array{id: string, values: list<float>, is_censored: bool, backlog_vst_minutes: int, vst_default_minutes: int, vst_demand_minutes: int, work_date: string}>
     */
    public function build(CarbonImmutable $dari, CarbonImmutable $sampai, bool $excludeIncomplete): array
    {
        $kueri = DailyWorkload::query()
            ->whereDate('work_date', '>=', $dari->toDateString())
            ->whereDate('work_date', '<=', $sampai->toDateString())
            ->orderBy('work_date');

        if ($excludeIncomplete) {
            $kueri->where('has_data', true);
        }

        $titik = [];
        foreach ($kueri->get() as $hari) {
            $tanggal = CarbonImmutable::parse($hari->work_date)->toDateString();
            $titik[] = [
                'id' => $tanggal,
                'work_date' => $tanggal,
                'values' => array_map(
                    fn (WorkloadFeature $f): float => (float) $hari->{$f->column()},
                    WorkloadFeature::cases(),
                ),
                'is_censored' => (bool) $hari->is_censored,
                'backlog_vst_minutes' => (int) $hari->backlog_vst_minutes,
                'vst_default_minutes' => (int) $hari->vst_default_minutes,
                'vst_demand_minutes' => (int) $hari->vst_demand_minutes,
            ];
        }

        return $titik;
    }

    public function count(CarbonImmutable $dari, CarbonImmutable $sampai, bool $excludeIncomplete): int
    {
        return count($this->build($dari, $sampai, $excludeIncomplete));
    }
}
