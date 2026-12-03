<?php

namespace App\Models;

use App\Enums\AnomalyCode;
use App\Enums\Severity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Anomaly extends Model
{
    protected $fillable = [
        'import_id', 'code', 'severity', 'sheet_name', 'excel_row', 'work_date', 'work_log_id',
        'job_block_id', 'mechanic_id', 'message', 'context',
    ];

    protected function casts(): array
    {
        return [
            'code' => AnomalyCode::class,
            'severity' => Severity::class,
            'work_date' => 'date',
            'context' => 'array',
        ];
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(Import::class);
    }
}
