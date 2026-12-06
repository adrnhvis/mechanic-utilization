<?php

namespace App\Http\Resources\V1;

use App\Models\ClusteringResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ClusteringResult
 */
class ClusteringResultResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'period_key' => $this->period_key,
            'period_start' => $this->period_start?->toDateString(),
            'period_end' => $this->period_end?->toDateString(),
            'label' => EnumValue::of($this->centroid?->label),
            'feature_values' => $this->feature_values ?? [],
            'silhouette_sample' => $this->silhouette_sample,
            'distance_to_centroid' => $this->distance_to_centroid,
            'is_censored' => $this->is_censored,
            'is_outlier' => $this->is_outlier,
        ];
    }
}
