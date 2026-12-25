<?php

namespace App\Services\Settings;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

final class SettingsRepository
{
    public const CACHE_KEY = 'settings:current';

    public function current(): Setting
    {
        // Cache menyimpan atribut mentah (array), bukan objek model: objek hasil serialisasi
        // gagal di-unserialize saat class berubah (__PHP_Incomplete_Class).
        $attributes = Cache::rememberForever(self::CACHE_KEY, function (): array {
            return Setting::query()->firstOrCreate(['id' => 1], $this->defaults())->getAttributes();
        });

        $setting = (new Setting)->setRawAttributes($attributes, true);
        $setting->exists = true;

        return $setting;
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Nilai default dari PRD §6.2 dan FEAT-01 bagian (c).
     *
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        return [
            'weekly_fee_rupiah' => 66_000_000,
            'mechanics_per_shift' => 2,
            'minutes_per_shift' => 480,
            'shifts_per_day' => 3,
            'days_per_week' => 7,
            'default_vst_minutes' => 180,
            'ts_standard_minutes' => 180,
            'target_utilization_bp' => 8000,
            'day_basis' => 'covered',
            'metrics_version' => 1,
        ];
    }
}
