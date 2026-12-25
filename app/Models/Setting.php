<?php

namespace App\Models;

use App\Enums\DayBasis;
use App\Services\Metrics\MetricsCache;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Setting extends Model
{
    use LogsActivity;

    protected $fillable = [
        'weekly_fee_rupiah',
        'mechanics_per_shift',
        'minutes_per_shift',
        'shifts_per_day',
        'days_per_week',
        'default_vst_minutes',
        'ts_standard_minutes',
        'target_utilization_bp',
        'day_basis',
        'metrics_version',
    ];

    protected function casts(): array
    {
        return [
            'weekly_fee_rupiah' => 'integer',
            'mechanics_per_shift' => 'integer',
            'minutes_per_shift' => 'integer',
            'shifts_per_day' => 'integer',
            'days_per_week' => 'integer',
            'default_vst_minutes' => 'integer',
            'ts_standard_minutes' => 'integer',
            'target_utilization_bp' => 'integer',
            'day_basis' => DayBasis::class,
            'metrics_version' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logExcept(['metrics_version', 'updated_at'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('settings');
    }

    protected static function booted(): void
    {
        static::saved(fn () => MetricsCache::forgetSettings());
    }
}
