<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClusteringResult extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'clustering_run_id', 'clustering_centroid_id', 'period_key', 'period_start', 'period_end', 'feature_values',
        'silhouette_sample', 'distance_to_centroid', 'is_censored', 'is_outlier',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'feature_values' => 'array',
            'silhouette_sample' => 'float',
            'distance_to_centroid' => 'float',
            'is_censored' => 'boolean',
            'is_outlier' => 'boolean',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(ClusteringRun::class, 'clustering_run_id');
    }

    public function centroid(): BelongsTo
    {
        return $this->belongsTo(ClusteringCentroid::class, 'clustering_centroid_id');
    }
}
