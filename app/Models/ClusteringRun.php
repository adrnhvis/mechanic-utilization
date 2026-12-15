<?php

namespace App\Models;

use App\Enums\AiErrorCode;
use App\Enums\AnalysisUnit;
use App\Enums\ClusteringEngine;
use App\Enums\RunStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClusteringRun extends Model
{
    protected $fillable = [
        'uuid', 'user_id', 'status', 'unit', 'engine', 'date_from', 'date_to', 'exclude_incomplete', 'requested_features',
        'used_features', 'dropped_features', 'k_max_effective', 'n_points', 'selected_k', 'requested_k', 'selection_reason',
        'silhouette', 'quality_flag', 'random_state', 'n_init', 'settings_snapshot', 'scaler_mean', 'scaler_scale',
        'warnings', 'schema_version', 'script_version', 'sklearn_version', 'error_code', 'error_message',
        'exit_code', 'started_at', 'finished_at', 'duration_ms',
    ];

    protected function casts(): array
    {
        return [
            'status' => RunStatus::class,
            'unit' => AnalysisUnit::class,
            'engine' => ClusteringEngine::class,
            'error_code' => AiErrorCode::class,
            'date_from' => 'date',
            'date_to' => 'date',
            'exclude_incomplete' => 'boolean',
            'requested_features' => 'array',
            'used_features' => 'array',
            'dropped_features' => 'array',
            'settings_snapshot' => 'array',
            'scaler_mean' => 'array',
            'scaler_scale' => 'array',
            'warnings' => 'array',
            'silhouette' => 'float',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function selectionReasonLabel(): string
    {
        return match ($this->selection_reason) {
            'manual' => 'dipilih manual oleh SOH',
            'max_silhouette' => 'silhouette tertinggi',
            'tie_smaller_k' => 'skor mirip, dipilih k terkecil',
            default => '-',
        };
    }

    public function kScores(): HasMany
    {
        return $this->hasMany(ClusteringKScore::class);
    }

    public function centroids(): HasMany
    {
        return $this->hasMany(ClusteringCentroid::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(ClusteringResult::class);
    }
}
