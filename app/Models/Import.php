<?php

namespace App\Models;

use App\Enums\ImportSource;
use App\Enums\ImportStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Import extends Model
{
    protected $fillable = [
        'user_id', 'source', 'original_filename', 'stored_path', 'file_hash', 'period_year', 'period_month',
        'status', 'is_active', 'sheets_read', 'rows_read', 'work_logs_created', 'blocks_created',
        'anomaly_count', 'warnings', 'error_message', 'started_at', 'finished_at', 'duration_ms',
    ];

    protected function casts(): array
    {
        return [
            'source' => ImportSource::class,
            'status' => ImportStatus::class,
            'is_active' => 'boolean',
            'warnings' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function workLogs(): HasMany
    {
        return $this->hasMany(WorkLog::class);
    }

    public function anomalies(): HasMany
    {
        return $this->hasMany(Anomaly::class);
    }
}
