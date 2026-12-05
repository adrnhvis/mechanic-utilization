<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\EnumValue;
use App\Services\Settings\SettingsRepository;
use Illuminate\Http\JsonResponse;

/**
 * Asumsi kontrak aktif (FEAT-07), hanya baca. Perubahan tetap lewat panel web agar tercatat di audit.
 */
class SettingController extends Controller
{
    public function __invoke(SettingsRepository $settings): JsonResponse
    {
        $s = $settings->current();

        return response()->json(['data' => [
            'weekly_fee_rupiah' => $s->weekly_fee_rupiah,
            'mechanics_per_shift' => $s->mechanics_per_shift,
            'minutes_per_shift' => $s->minutes_per_shift,
            'shifts_per_day' => $s->shifts_per_day,
            'days_per_week' => $s->days_per_week,
            'default_vst_minutes' => $s->default_vst_minutes,
            'target_utilization_bp' => $s->target_utilization_bp,
            'day_basis' => EnumValue::of($s->day_basis),
        ]]);
    }
}
