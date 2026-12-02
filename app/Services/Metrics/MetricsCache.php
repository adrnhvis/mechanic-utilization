<?php

namespace App\Services\Metrics;

use App\Services\Settings\SettingsRepository;
use Illuminate\Support\Facades\Cache;

/**
 * Cache metrik berversi (AP-6). Tanpa Cache::tags.
 * Versi disimpan di kolom settings.metrics_version; bump() menaikkannya,
 * sehingga key lama otomatis tidak terpakai lagi.
 */
final class MetricsCache
{
    public static function forgetSettings(): void
    {
        app(SettingsRepository::class)->forget();
    }

    public static function version(): int
    {
        return (int) app(SettingsRepository::class)->current()->metrics_version;
    }

    public static function key(string $scope): string
    {
        return 'metrics:v'.self::version().':'.$scope;
    }

    public static function bump(): void
    {
        $repo = app(SettingsRepository::class);
        $setting = $repo->current();
        $setting->increment('metrics_version');
        $repo->forget();
    }
}
