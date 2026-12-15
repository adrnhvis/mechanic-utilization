<?php

namespace App\Http\Resources\V2;

use App\Models\JobBlock;
use App\Models\WorkLog;
use Illuminate\Http\Request;

/**
 * Detail blok + log kerja di dalamnya. Remarks dan anomali tidak dikirim ke karyawan.
 *
 * @mixin JobBlock
 */
class WorkBlockDetailResource extends WorkBlockResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return parent::toArray($request) + [
            'logs' => $this->workLogs()
                ->orderBy('start_minute')
                ->orderBy('excel_row')
                ->get()
                ->map(fn (WorkLog $log): array => [
                    'id' => $log->id,
                    'description' => $log->description,
                    'start_minute' => $log->start_minute,
                    'finish_minute' => $log->finish_minute,
                    'start_time' => self::time($log->start_minute),
                    'finish_time' => self::time($log->finish_minute),
                    'duration_minutes' => $log->duration_minutes,
                    'vst_minutes' => $log->vst_raw_minutes,
                ])->all(),
        ];
    }

    private static function time(?int $minutes): ?string
    {
        if ($minutes === null) {
            return null;
        }

        return sprintf('%02d:%02d', intdiv($minutes, 60) % 24, $minutes % 60);
    }
}
