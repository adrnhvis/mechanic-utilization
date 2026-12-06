<?php

namespace App\Http\Resources\V1;

use App\Models\Anomaly;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Anomaly
 */
class AnomalyResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'import_id' => $this->import_id,
            'code' => EnumValue::of($this->code),
            'severity' => EnumValue::of($this->severity),
            'sheet_name' => $this->sheet_name,
            'excel_row' => $this->excel_row,
            'work_date' => $this->work_date?->toDateString(),
            'mechanic_id' => $this->mechanic_id,
            'job_block_id' => $this->job_block_id,
            'message' => $this->message,
        ];
    }
}
