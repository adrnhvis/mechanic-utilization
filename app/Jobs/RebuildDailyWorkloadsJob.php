<?php

namespace App\Jobs;

use App\Models\DailyWorkload;
use App\Services\Metrics\MetricsCache;
use App\Services\Settings\SettingsRepository;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Memperbarui billed_minutes dan utilization_bp di daily_workloads setelah kontrak berubah (FEAT-07 langkah 4).
 * Fitur lain (MO, VST, backlog) tidak bergantung pada kontrak dan tidak dihitung ulang di sini.
 */
class RebuildDailyWorkloadsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(SettingsRepository $settings): void
    {
        $setting = $settings->current();
        $billed = (int) $setting->mechanics_per_shift * (int) $setting->minutes_per_shift * (int) $setting->shifts_per_day;

        DailyWorkload::query()->orderBy('id')->chunkById(500, function ($rows) use ($billed): void {
            foreach ($rows as $row) {
                $row->forceFill([
                    'billed_minutes' => $billed,
                    'utilization_bp' => $billed > 0 ? (int) round(10000 * $row->recorded_minutes / $billed) : 0,
                    'is_censored' => ($billed > 0 && (int) round(10000 * $row->recorded_minutes / $billed) >= 9500) || $row->recorded_minutes > $billed,
                ])->save();
            }
        });

        MetricsCache::bump();
    }
}
