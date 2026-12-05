<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Metrics\MetricsService;
use BackedEnum;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Angka dashboard untuk mobile. Sumber sama dengan panel web (MetricsService, cache berversi).
 * Semua angka integer mentah: menit, rupiah, basis point (AP-2).
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, MetricsService $metrics): JsonResponse
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'between:2000,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
        ]);

        $hasil = $metrics->forPeriod((int) $data['year'], isset($data['month']) ? (int) $data['month'] : null);

        return response()->json(['data' => $this->normalisasi($hasil)]);
    }

    private function normalisasi(mixed $nilai): mixed
    {
        if ($nilai instanceof CarbonInterface) {
            return $nilai->toDateString();
        }

        if ($nilai instanceof BackedEnum) {
            return $nilai->value;
        }

        if (is_array($nilai)) {
            return array_map(fn (mixed $v): mixed => $this->normalisasi($v), $nilai);
        }

        return $nilai;
    }
}
