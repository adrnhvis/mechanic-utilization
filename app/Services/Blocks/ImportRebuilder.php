<?php

namespace App\Services\Blocks;

use App\Models\Anomaly;
use App\Models\DailyWorkload;
use App\Models\JobBlock;
use App\Models\Setting;
use App\Models\WorkLog;
use App\Models\WorkOrder;
use App\Services\Anomalies\AnomalyDetector;
use App\Services\Settings\SettingsRepository;
use App\Services\Status\WorkOrderStatusResolver;
use App\Services\Workload\DailyWorkloadBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Membangun job_blocks, work_orders, anomalies, dan daily_workloads setelah work_logs tersimpan.
 * Dipanggil dari dalam transaksi import (PRD §7.1 langkah 6d–6f, FEAT-04 bagian e).
 */
final class ImportRebuilder
{
    public function __construct(
        private readonly WorkOrderStatusResolver $statusResolver,
        private readonly AnomalyDetector $anomalies,
        private readonly DailyWorkloadBuilder $workloads,
    ) {}

    /**
     * @param  Collection<int, array<string, mixed>>  $enrichedLogs  log dari WorkLogEnricher (sudah ada id work_log di DB)
     * @param  list<array{sheet: string, missing: list<string>}>  $headerIssues
     */
    /**
     * @param  array<string, JobBlock>  $manualSnapshot  vst_manual dari blok sebelum dihapus, keyed by job_block_code
     */
    public function rebuild(int $importId, Collection $enrichedLogs, array $headerIssues, int $periodYear, int $periodMonth, array $manualSnapshot = []): int
    {
        $setting = app(SettingsRepository::class)->current();
        $defaultVst = (int) $setting->default_vst_minutes;
        $minutesPerShift = (int) $setting->minutes_per_shift;

        $blocks = $this->blocks($importId, $enrichedLogs, $defaultVst, $manualSnapshot);

        $this->workOrders($enrichedLogs);

        $anomalyRows = $this->anomalies->detect($enrichedLogs, $minutesPerShift, $headerIssues);
        foreach ($anomalyRows as $row) {
            Anomaly::query()->create($row + ['import_id' => $importId]);
        }

        $this->dailyWorkloads($periodYear, $periodMonth, $blocks, $enrichedLogs, $setting);

        return count($anomalyRows);
    }

    /**
     * Membentuk blok dan memulihkan vst_manual dari blok lama (AC-04-3).
     *
     * @return Collection<int, JobBlock>
     */
    private function blocks(int $importId, Collection $logs, int $defaultVst, array $manualSnapshot): Collection
    {
        $existingManual = collect($manualSnapshot);

        $built = (new JobBlockBuilder)->build($logs);

        $saved = collect();
        foreach ($built as $b) {
            $block = JobBlock::query()->create([
                'job_block_code' => $b['job_block_code'],
                'display_job_id' => $b['display_job_id'],
                'import_id' => $importId,
                'work_date' => $b['work_date'],
                'period_year' => (int) substr($b['work_date'], 0, 4),
                'period_month' => (int) substr($b['work_date'], 5, 2),
                'shift' => $b['shift'],
                'mechanic_id' => $b['mechanic_id'],
                'mo_number' => $b['mo_number'],
                'unit_number' => $b['unit_number'],
                'seq' => $b['seq'],
                'entry_count' => $b['entry_count'],
                'first_start_at' => $b['first_start_at'],
                'last_finish_at' => $b['last_finish_at'],
                'total_minutes' => $b['total_minutes'],
                'vst_excel_minutes' => $b['vst_excel_minutes'],
                'vst_excel_count' => $b['vst_excel_count'],
                'block_status' => $b['block_status'],
                'exceeds_shift_limit' => false,
            ]);

            // Pulihkan VST manual berdasarkan job_block_code yang identik (FR-02.7.5 langkah a).
            if (isset($existingManual[$b['job_block_code']])) {
                $old = $existingManual[$b['job_block_code']];
                $block->forceFill([
                    'vst_manual_minutes' => $old->vst_manual_minutes,
                    'vst_manual_by' => $old->vst_manual_by,
                    'vst_manual_at' => $old->vst_manual_at,
                ])->save();
            }

            $saved->push($block);
        }

        // job_block_id: setiap work log (sheet + baris) dipetakan ke blok yang memuatnya.
        $blockIdByRow = [];
        foreach ($saved as $index => $block) {
            foreach ($built[$index]['log_keys'] as $rowKey) {
                $blockIdByRow[$rowKey] = $block->id;
            }
        }
        foreach ($blockIdByRow as $rowKey => $blockId) {
            [$sheet, $row] = explode('-', $rowKey, 2);
            WorkLog::query()
                ->where('import_id', $importId)
                ->where('sheet_name', $sheet)
                ->where('excel_row', (int) $row)
                ->update(['job_block_id' => $blockId]);
        }

        return $saved;
    }

    /**
     * Status terkini tiap MO dari semua log MO di DB (FEAT-04, AC-04-4).
     */
    private function workOrders(Collection $logs): void
    {
        $byMo = $logs->filter(fn (array $l): bool => ($l['mo_number'] ?? null) !== null)->groupBy('mo_number');

        foreach ($byMo as $mo => $moLogs) {
            $status = $this->statusResolver->resolve(collect($moLogs));

            WorkOrder::query()->updateOrCreate(
                ['mo_number' => $mo],
                [
                    'unit_number' => collect($moLogs)->pluck('unit_number')->filter()->first(),
                    'current_status' => $status['status']->value,
                    'current_pending_reason' => $status['pending_reason']?->value,
                    'first_work_date' => collect($moLogs)->min(fn (array $l): string => $l['work_date']->toDateString()),
                    'last_work_date' => collect($moLogs)->max(fn (array $l): string => $l['work_date']->toDateString()),
                    'status_date' => $status['status_date']?->toDateString(),
                    'total_minutes' => (int) collect($moLogs)->sum('duration_minutes'),
                    'entry_count' => count($moLogs),
                ],
            );
        }
    }

    /**
     * Membangun ulang daily_workloads untuk seluruh tanggal yang tercakup import aktif.
     *
     * @param  Collection<int, JobBlock>  $blocks
     */
    private function dailyWorkloads(int $year, int $month, Collection $blocks, Collection $logs, Setting $setting): void
    {
        $dates = [];
        $lastDay = $logs->max(fn (array $l): string => $l['work_date']->toDateString());
        if ($lastDay === null) {
            return;
        }
        $end = CarbonImmutable::parse($lastDay);
        for ($d = CarbonImmutable::create($year, $month, 1); $d->lessThanOrEqualTo($end); $d = $d->addDay()) {
            $dates[] = $d;
        }

        // Hapus per periode (bukan per tanggal): kolom date disimpan sebagai datetime di SQLite,
        // sehingga perbandingan string tanggal tidak andal.
        DailyWorkload::query()->where('period_year', $year)->where('period_month', $month)->delete();

        $blockRows = $blocks->map(fn (JobBlock $b): array => [
            'work_date' => $b->work_date->toDateString(),
            'mo_number' => $b->mo_number,
            'mechanic_id' => $b->mechanic_id,
            'total_minutes' => $b->total_minutes,
            'vst_eff_minutes' => $b->effectiveVstMinutes((int) $setting->default_vst_minutes),
            'vst_source' => $b->vstSource()->value,
        ]);

        $rows = $this->workloads->build(
            $dates,
            $blockRows,
            $logs->map(fn (array $l): array => $l + ['work_date' => $l['work_date']->toDateString()]),
            (int) $setting->minutes_per_shift,
            (int) $setting->shifts_per_day,
            (int) $setting->mechanics_per_shift,
        );

        foreach ($rows as $row) {
            DailyWorkload::query()->create($row + ['built_at' => now()]);
        }
    }
}
