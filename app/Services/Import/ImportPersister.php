<?php

namespace App\Services\Import;

use App\Enums\ImportStatus;
use App\Models\Anomaly;
use App\Models\Import;
use App\Models\JobBlock;
use App\Models\WorkLog;
use App\Services\Blocks\ImportRebuilder;
use Illuminate\Support\Facades\DB;

/**
 * Menyimpan hasil parser dalam satu transaksi atomik (PRD §7.1 langkah 6, FR-026).
 * Jika gagal, transaksi di-rollback dan import lama tetap aktif.
 */
final class ImportPersister
{
    public const CHUNK = 500;

    /**
     * @param  list<array<string, mixed>>  $logs  dari SheetParser (bentuk sudah siap simpan)
     */
    /**
     * @param  list<array<string, mixed>>  $logs  dari SheetParser (bentuk sudah siap simpan)
     * @param  list<array{sheet: string, missing: list<string>}>  $headerIssues
     */
    public function persist(Import $import, array $logs, array $headerIssues = []): Import
    {
        DB::transaction(function () use ($import, $logs, $headerIssues): void {
            Import::query()
                ->where('period_year', $import->period_year)
                ->where('period_month', $import->period_month)
                ->where('is_active', true)
                ->where('id', '!=', $import->id)
                ->update(['is_active' => false]);

            // Import lama periode ini diganti: work_logs, job_blocks (non-manual), dan anomali ikut hilang.
            // job_blocks yang ber-vst_manual dipulihkan lewat ImportRebuilder dari daftar sebelum penghapusan.
            $oldImportIds = Import::query()
                ->where('period_year', $import->period_year)
                ->where('period_month', $import->period_month)
                ->where('id', '!=', $import->id)
                ->pluck('id');

            // Snapshot vst_manual SEBELUM blok lama dihapus (FR-02.7.5). Dipulihkan oleh ImportRebuilder.
            $manualSnapshot = JobBlock::query()
                ->whereNotNull('vst_manual_minutes')
                ->whereIn('import_id', $oldImportIds->push($import->id))
                ->get(['job_block_code', 'vst_manual_minutes', 'vst_manual_by', 'vst_manual_at'])
                ->keyBy('job_block_code')
                ->all();

            Anomaly::query()->where('import_id', $import->id)->delete();
            JobBlock::query()->whereIn('import_id', $oldImportIds)->orWhere('import_id', $import->id)->delete();
            WorkLog::query()->where('import_id', $import->id)->delete();

            foreach (array_chunk($logs, self::CHUNK) as $chunk) {
                WorkLog::query()->insert(array_map(
                    fn (array $log): array => $this->toRow($import, $log),
                    $chunk,
                ));
            }

            $saved = WorkLog::query()->where('import_id', $import->id)->get();
            $enriched = collect($logs)->map(fn (array $log): array => $log + [
                'row_key' => $log['sheet_name'].'-'.$log['excel_row'],
            ]);

            $anomalyCount = app(ImportRebuilder::class)->rebuild(
                $import->id,
                $enriched,
                $headerIssues,
                (int) $import->period_year,
                (int) $import->period_month,
                $manualSnapshot,
            );

            $import->forceFill([
                'work_logs_created' => $saved->count(),
                'blocks_created' => JobBlock::query()->where('import_id', $import->id)->count(),
                'anomaly_count' => $anomalyCount,
                'status' => ImportStatus::Completed,
                'is_active' => true,
            ])->save();
        });

        return $import->refresh();
    }

    /**
     * @param  array<string, mixed>  $log
     * @return array<string, mixed>
     */
    private function toRow(Import $import, array $log): array
    {
        $date = $log['work_date'];

        return [
            'import_id' => $import->id,
            'sheet_name' => $log['sheet_name'],
            'excel_row' => $log['excel_row'],
            'row_seq' => 0,
            'work_date' => $date->toDateString(),
            'period_year' => (int) $date->year,
            'period_month' => (int) $date->month,
            'iso_year' => (int) $date->isoWeekYear(),
            'iso_week' => (int) $date->isoWeek(),
            'shift' => $log['shift'],
            'mechanic_id' => $log['mechanic_id'] ?? null,
            'mechanic_raw' => $log['mechanic_raw'],
            'unit_number' => $log['unit_number'],
            'mo_number' => $log['mo_number'],
            'function_group' => $log['function_group'] ?? null,
            'job_category' => $log['job_category'],
            'description' => $log['description'],
            'remarks' => $log['remarks'],
            'vst_raw_minutes' => $log['vst_raw_minutes'],
            'start_minute' => $log['start_minute'],
            'finish_minute' => $log['finish_minute'],
            'duration_minutes' => $log['duration_minutes'],
            'is_duration_valid' => $log['is_duration_valid'],
            'carried_fields' => json_encode($log['carried_fields']),
            'status_hit' => $log['status_hit'] ?? null,
            'pending_reason_hit' => $log['pending_reason_hit'] ?? null,
            'is_waiting_travel' => (bool) ($log['is_waiting_travel'] ?? false),
            'negation_hit' => (bool) ($log['negation_hit'] ?? false),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
