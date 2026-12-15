<?php

namespace App\Models;

use App\Enums\PendingReason;
use App\Enums\StatusHit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkLog extends Model
{
    protected $fillable = [
        'import_id', 'job_block_id', 'sheet_name', 'excel_row', 'row_seq', 'work_date', 'period_year', 'period_month',
        'iso_year', 'iso_week', 'shift', 'mechanic_id', 'mechanic_raw', 'unit_number', 'mo_number',
        'function_group', 'job_category', 'description', 'remarks', 'vst_raw_minutes', 'start_minute',
        'finish_minute', 'start_at', 'finish_at', 'duration_minutes', 'is_duration_valid', 'carried_fields',
        'status_hit', 'pending_reason_hit', 'negation_hit', 'is_waiting_travel', 'parse_notes',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'start_at' => 'datetime',
            'finish_at' => 'datetime',
            'is_duration_valid' => 'boolean',
            'negation_hit' => 'boolean',
            'is_waiting_travel' => 'boolean',
            'carried_fields' => 'array',
            'parse_notes' => 'array',
            'status_hit' => StatusHit::class,
            'pending_reason_hit' => PendingReason::class,
        ];
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(Import::class);
    }

    public function mechanic(): BelongsTo
    {
        return $this->belongsTo(Mechanic::class);
    }
}
