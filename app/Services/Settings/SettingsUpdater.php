<?php

namespace App\Services\Settings;

use App\Jobs\RebuildDailyWorkloadsJob;
use App\Jobs\ReevaluateShiftLimitJob;
use App\Models\Setting;
use App\Services\Metrics\MetricsCache;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;

/**
 * Menyimpan asumsi kontrak dan memicu pembangunan ulang yang relevan (FEAT-07 bagian c, langkah 1–4).
 * Activity log dicatat otomatis oleh trait LogsActivity di model Setting.
 */
final class SettingsUpdater
{
    /**
     * @param  array<string, mixed>  $data  nilai form dalam satuan tampilan (jam, persen, rupiah)
     * @return array{minutes_changed: bool, daily_changed: bool}
     */
    public function save(array $data): array
    {
        $setting = app(SettingsRepository::class)->current();
        $before = $setting->only(['minutes_per_shift', 'mechanics_per_shift', 'shifts_per_day']);

        $setting = DB::transaction(function () use ($setting, $data): Setting {
            $setting->fill([
                'weekly_fee_rupiah' => (int) $data['weekly_fee_rupiah'],
                'mechanics_per_shift' => (int) $data['mechanics_per_shift'],
                'minutes_per_shift' => (int) round(((float) $data['hours_per_shift']) * 60),
                'shifts_per_day' => (int) $data['shifts_per_day'],
                'days_per_week' => (int) $data['days_per_week'],
                'default_vst_minutes' => (int) round(((float) $data['default_vst_hours']) * 60),
                'ts_standard_minutes' => (int) round(((float) ($data['ts_standard_hours'] ?? 3)) * 60),
                'target_utilization_bp' => (int) round(((float) $data['target_utilization_percent']) * 100),
                'day_basis' => $data['day_basis'],
            ]);

            if ($setting->isDirty()) {
                $setting->save();
            }

            return $setting;
        });

        $after = $setting->only(['minutes_per_shift', 'mechanics_per_shift', 'shifts_per_day']);
        $minutesChanged = $before['minutes_per_shift'] !== $after['minutes_per_shift'];
        $dailyChanged = $before !== $after;

        if ($minutesChanged) {
            Bus::dispatch(new ReevaluateShiftLimitJob);
        }
        if ($dailyChanged) {
            Bus::dispatch(new RebuildDailyWorkloadsJob);
        }

        MetricsCache::bump();

        return ['minutes_changed' => $minutesChanged, 'daily_changed' => $dailyChanged];
    }
}
