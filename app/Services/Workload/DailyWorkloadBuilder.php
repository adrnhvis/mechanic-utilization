<?php

namespace App\Services\Workload;

use App\Enums\PendingReason;
use App\Enums\VstSource;
use App\Enums\WorkOrderStatus;
use App\Services\Status\WorkOrderStatusResolver;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Menghitung baris daily_workloads per tanggal (PRD §7.9, FEAT-04 FR).
 * Murni: menerima blok dan log dalam memori, menghasilkan baris siap simpan.
 */
final class DailyWorkloadBuilder
{
    /** Jendela aktivitas untuk backlog (OQ-05, 14 hari). */
    public const BACKLOG_WINDOW_DAYS = 14;

    /** Bobot VST dari Default pada backlog (PRD §7.9). */
    private const DEFAULT_BACKLOG_WEIGHT = 0.5;

    public function __construct(private readonly WorkOrderStatusResolver $statusResolver = new WorkOrderStatusResolver) {}

    /**
     * @param  Collection<int, array<string, mixed>>  $blocks  blok dengan vst_eff_minutes, vst_source, mo_number, mechanic_id, total_minutes, work_date
     * @param  Collection<int, array<string, mixed>>  $logs  log valid dengan duration_minutes, is_waiting_travel, mechanic_id, work_date, mo_number
     * @param  list<CarbonImmutable>  $dates  tanggal Covered yang dibangun
     * @return list<array<string, mixed>>
     */
    public function build(array $dates, Collection $blocks, Collection $logs, int $minutesPerShift, int $shiftsPerDay, int $mechanicsPerShift): array
    {
        $billedPerDay = $mechanicsPerShift * $minutesPerShift * $shiftsPerDay;
        $rows = [];

        foreach ($dates as $date) {
            $dayKey = $date->toDateString();
            $blocksD = $blocks->filter(fn (array $b): bool => $this->dayOf($b) === $dayKey)->values();
            $logsD = $logs->filter(fn (array $l): bool => $this->dayOf($l) === $dayKey && ($l['duration_minutes'] ?? 0) > 0)->values();

            $recorded = (int) $logsD->sum('duration_minutes');
            $waitingTravel = (int) $logsD->where('is_waiting_travel', true)->sum('duration_minutes');
            $vstDemand = (int) $blocksD->filter(fn (array $b): bool => $b['total_minutes'] > 0)->sum('vst_eff_minutes');
            $vstDefault = (int) $blocksD->where('vst_source', VstSource::Default->value)->sum('vst_eff_minutes');

            [$backlogCount, $backlogVst] = $this->backlog($date, $blocks, $logs, $blocksD);

            $rows[] = [
                'work_date' => $dayKey,
                'period_year' => (int) $date->year,
                'period_month' => (int) $date->month,
                'iso_year' => (int) $date->isoWeekYear(),
                'iso_week' => (int) $date->isoWeek(),
                'has_data' => $logsD->isNotEmpty() || $blocksD->isNotEmpty(),
                'active_mo_count' => $blocksD->pluck('mo_number')->unique()->count(),
                'vst_demand_minutes' => $vstDemand,
                'vst_default_minutes' => $vstDefault,
                'recorded_minutes' => $recorded,
                'waiting_travel_minutes' => $waitingTravel,
                'waiting_travel_ratio_bp' => $recorded > 0 ? (int) round(10000 * $waitingTravel / $recorded) : 0,
                'backlog_pending_mo' => $backlogCount,
                'backlog_vst_minutes' => $backlogVst,
                'active_mechanic_count' => $logsD->pluck('mechanic_id')->filter()->unique()->count(),
                'billed_minutes' => $billedPerDay,
                'utilization_bp' => $billedPerDay > 0 ? (int) round(10000 * $recorded / $billedPerDay) : 0,
                'is_censored' => ($billedPerDay > 0 && (int) round(10000 * $recorded / $billedPerDay) >= 9500) || $recorded > $billedPerDay,
            ];
        }

        return $rows;
    }

    /**
     * Backlog: MO Pending pada akhir hari sebelumnya, dengan aktivitas dalam 14 hari,
     * yang tidak dikerjakan hari ini. VST diambil dari blok terakhir MO itu.
     *
     * @return array{0: int, 1: int}
     */
    private function backlog(CarbonImmutable $date, Collection $blocks, Collection $logs, Collection $blocksToday): array
    {
        $yesterday = $date->subDay();
        $windowStart = $date->subDays(self::BACKLOG_WINDOW_DAYS)->toDateString();
        $yesterdayKey = $yesterday->toDateString();

        $logsUntil = $logs->filter(fn (array $l): bool => $this->dayOf($l) <= $yesterdayKey)->groupBy('mo_number');
        $todayMos = $blocksToday->pluck('mo_number')->unique()->flip();

        $count = 0;
        $vst = 0;

        foreach ($logsUntil as $mo => $moLogs) {
            if ($mo === null || $mo === '') {
                continue;
            }

            $logsAsOf = collect($moLogs);
            $status = $this->statusResolver->resolve($logsAsOf);

            if ($status['status'] !== WorkOrderStatus::Pending) {
                continue;
            }

            $lastActivity = $logsAsOf->max(fn (array $l): string => $this->dayOf($l));
            if ($lastActivity < $windowStart) {
                continue;
            }

            if (isset($todayMos[$mo])) {
                continue;
            }

            $count++;

            if ($status['pending_reason'] === PendingReason::WaitingPart) {
                continue;
            }

            $lastBlock = $blocks->filter(fn (array $b): bool => $b['mo_number'] === $mo && $this->dayOf($b) <= $yesterdayKey)
                ->sortByDesc(fn (array $b): string => $this->dayOf($b))
                ->first();

            if ($lastBlock === null) {
                continue;
            }

            $weight = $lastBlock['vst_source'] === VstSource::Default->value ? self::DEFAULT_BACKLOG_WEIGHT : 1.0;
            $vst += (int) round($lastBlock['vst_eff_minutes'] * $weight);
        }

        return [$count, $vst];
    }

    /**
     * Tanggal kerja sebagai string Y-m-d, dari CarbonImmutable atau string.
     *
     * @param  array<string, mixed>  $row
     */
    private function dayOf(array $row): string
    {
        $date = $row['work_date'];

        return $date instanceof CarbonImmutable ? $date->toDateString() : (string) $date;
    }
}
