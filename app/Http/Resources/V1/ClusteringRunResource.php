<?php

namespace App\Http\Resources\V1;

use App\Models\ClusteringRun;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ClusteringRun
 */
class ClusteringRunResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => EnumValue::of($this->status),
            'unit' => EnumValue::of($this->unit),
            'date_from' => $this->date_from?->toDateString(),
            'date_to' => $this->date_to?->toDateString(),
            'n_points' => $this->n_points,
            'selected_k' => $this->selected_k,
            'selection_reason' => $this->selection_reason,
            'silhouette' => $this->silhouette,
            'quality_flag' => $this->quality_flag,
            'used_features' => $this->used_features ?? [],
            'dropped_features' => $this->dropped_features ?? [],
            'error' => $this->error_code === null ? null : [
                'code' => $this->error_code->value,
                'message' => $this->error_code->message(),
            ],
            'script_version' => $this->script_version,
            'sklearn_version' => $this->sklearn_version,
            'started_at' => $this->started_at?->toIso8601String(),
            'finished_at' => $this->finished_at?->toIso8601String(),
            'duration_ms' => $this->duration_ms,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
