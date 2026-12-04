<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClusteringKScore extends Model
{
    public $timestamps = false;

    protected $fillable = ['clustering_run_id', 'k', 'silhouette', 'inertia', 'is_selected'];

    protected function casts(): array
    {
        return [
            'is_selected' => 'boolean',
            'silhouette' => 'float',
            'inertia' => 'float',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(ClusteringRun::class, 'clustering_run_id');
    }
}
