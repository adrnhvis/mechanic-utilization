<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyWorkload extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'work_date', 'period_year', 'period_month', 'iso_year', 'iso_week', 'has_data', 'active_mo_count',
        'vst_demand_minutes', 'vst_default_minutes', 'recorded_minutes', 'waiting_travel_minutes',
        'waiting_travel_ratio_bp', 'backlog_pending_mo', 'backlog_vst_minutes', 'active_mechanic_count',
        'billed_minutes', 'utilization_bp', 'is_censored', 'built_at',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'has_data' => 'boolean',
            'is_censored' => 'boolean',
            'built_at' => 'datetime',
        ];
    }
}
