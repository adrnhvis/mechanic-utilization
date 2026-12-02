<?php

namespace App\Services\Import;

use App\Enums\ImportStatus;
use App\Models\Import;
use App\Models\WorkLog;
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
    public function persist(Import $import, array $logs): Import
    {
        DB::transaction(function () use ($import, $logs): void {
            Import::query()
                ->where('period_year', $import->period_year)
                ->where('period_month', $import->period_month)
                ->where('is_active', true)
                ->where('id', '!=', $import->id)
                ->update(['is_active' => false]);

            WorkLog::query()
                ->where('import_id', $import->id)
                ->delete();

            foreach (array_chunk($logs, self::CHUNK) as $chunk) {
                WorkLog::query()->insert(array_map(
                    fn (array $log): array => $this->toRow($import, $log),
                    $chunk,
                ));
            }

            $import->forceFill([
                'work_logs_created' => count($logs),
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
            'job_category' => $log['job_category'],
            'description' => $log['description'],
            'remarks' => $log['remarks'],
            'vst_raw_minutes' => $log['vst_raw_minutes'],
            'start_minute' => $log['start_minute'],
            'finish_minute' => $log['finish_minute'],
            'duration_minutes' => $log['duration_minutes'],
            'is_duration_valid' => $log['is_duration_valid'],
            'carried_fields' => json_encode($log['carried_fields']),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
