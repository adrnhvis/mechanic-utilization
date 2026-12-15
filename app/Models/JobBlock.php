<?php

namespace App\Models;

use App\Enums\StatusHit;
use App\Enums\VstSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class JobBlock extends Model
{
    protected $fillable = [
        'job_block_code', 'display_job_id', 'import_id', 'work_date', 'period_year', 'period_month',
        'shift', 'mechanic_id', 'mo_number', 'unit_number', 'seq', 'entry_count', 'first_start_at',
        'last_finish_at', 'total_minutes', 'vst_excel_minutes', 'vst_excel_count', 'vst_manual_minutes',
        'vst_manual_by', 'vst_manual_at', 'block_status', 'exceeds_shift_limit',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'first_start_at' => 'datetime',
            'last_finish_at' => 'datetime',
            'vst_manual_at' => 'datetime',
            'exceeds_shift_limit' => 'boolean',
            'block_status' => StatusHit::class,
        ];
    }

    public function mechanic(): BelongsTo
    {
        return $this->belongsTo(Mechanic::class);
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(Import::class);
    }

    public function workLogs(): HasMany
    {
        return $this->hasMany(WorkLog::class);
    }

    /**
     * MO induk blok. work_orders tidak menyimpan job_block_id, jadi dihubungkan lewat mo_number.
     */
    public function workOrder(): HasOne
    {
        return $this->hasOne(WorkOrder::class, 'mo_number', 'mo_number');
    }

    /**
     * VST efektif dalam menit: manual, lalu Excel (SUM), lalu default (PRD R-09, FR-044).
     */
    public function effectiveVstMinutes(int $defaultVstMinutes): int
    {
        return $this->vst_manual_minutes ?? $this->vst_excel_minutes ?? $defaultVstMinutes;
    }

    public function vstSource(): VstSource
    {
        return match (true) {
            $this->vst_manual_minutes !== null => VstSource::Manual,
            $this->vst_excel_minutes !== null => VstSource::Excel,
            default => VstSource::Default,
        };
    }
}
