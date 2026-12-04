<?php

namespace App\Models;

use App\Enums\ClusterLabel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClusteringCentroid extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'clustering_run_id', 'cluster_index', 'label_rank', 'label', 'member_count', 'centroid_scaled', 'centroid_raw',
        'mean_vst_demand_minutes', 'mean_backlog_vst_minutes', 'need_minutes', 'mechanics_per_day_needed',
        'mechanics_per_shift_needed', 'contract_mechanics_per_shift', 'gap_vs_contract', 'censored_share_bp',
        'default_vst_share_bp', 'max_member_distance',
    ];

    protected function casts(): array
    {
        return [
            'label' => ClusterLabel::class,
            'centroid_scaled' => 'array',
            'centroid_raw' => 'array',
            'max_member_distance' => 'float',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(ClusteringRun::class, 'clustering_run_id');
    }

    public function results(): HasMany
    {
        return $this->hasMany(ClusteringResult::class);
    }
}
