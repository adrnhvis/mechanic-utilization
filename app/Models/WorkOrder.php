<?php

namespace App\Models;

use App\Enums\PendingReason;
use App\Enums\WorkOrderStatus;
use Illuminate\Database\Eloquent\Model;

class WorkOrder extends Model
{
    protected $fillable = [
        'mo_number', 'unit_number', 'current_status', 'current_pending_reason', 'first_work_date',
        'last_work_date', 'status_date', 'total_minutes', 'block_count', 'mechanic_count', 'entry_count',
    ];

    protected function casts(): array
    {
        return [
            'current_status' => WorkOrderStatus::class,
            'current_pending_reason' => PendingReason::class,
            'first_work_date' => 'date',
            'last_work_date' => 'date',
            'status_date' => 'date',
        ];
    }
}
