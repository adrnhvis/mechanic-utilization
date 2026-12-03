<?php

namespace App\Jobs;

use App\Models\Anomaly;
use App\Models\Import;
use App\Models\JobBlock;
use App\Models\WorkLog;
use App\Services\Anomalies\AnomalyDetector;
use App\Services\Metrics\MetricsCache;
use App\Services\Settings\SettingsRepository;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Menghitung ulang EXCEEDS_MAX_SHIFT_HOURS untuk semua import aktif setelah minutes_per_shift berubah (AC-04-10).
 * Anomali kode ini dihapus lalu dihitung ulang; blok ditandai ulang. Jam tidak pernah dipotong.
 */
class ReevaluateShiftLimitJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(SettingsRepository $settings): void
    {
        $minutesPerShift = (int) $settings->current()->minutes_per_shift;

        foreach (Import::query()->where('is_active', true)->get() as $import) {
            Anomaly::query()->where('import_id', $import->id)->where('code', 'EXCEEDS_MAX_SHIFT_HOURS')->delete();

            $logs = WorkLog::query()->where('import_id', $import->id)->get()->map(fn (WorkLog $wl): array => [
                'sheet_name' => $wl->sheet_name,
                'excel_row' => $wl->excel_row,
                'work_date' => $wl->work_date,
                'shift' => $wl->shift,
                'mechanic_id' => $wl->mechanic_id,
                'mo_number' => $wl->mo_number,
                'duration_minutes' => $wl->duration_minutes,
                'row_key' => $wl->sheet_name.'-'.$wl->excel_row,
                'mechanic_code' => $wl->mechanic?->code,
                'shift_code' => null,
                'start_at' => null,
                'finish_at' => null,
            ]);

            $rows = app(AnomalyDetector::class)->shiftLimit(collect($logs), $minutesPerShift);
            foreach ($rows as $row) {
                Anomaly::query()->create($row + ['import_id' => $import->id]);
            }

            JobBlock::query()->where('import_id', $import->id)->update(['exceeds_shift_limit' => false]);
            foreach ($rows as $row) {
                JobBlock::query()
                    ->where('import_id', $import->id)
                    ->where('mechanic_id', $row['mechanic_id'])
                    ->whereDate('work_date', $row['work_date'])
                    ->where('shift', $row['context']['shift'])
                    ->update(['exceeds_shift_limit' => true]);
            }
        }

        MetricsCache::bump();
    }
}
