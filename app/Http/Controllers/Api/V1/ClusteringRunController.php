<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RunStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\ClusteringResultResource;
use App\Http\Resources\V1\ClusteringRunResource;
use App\Http\Resources\V1\EnumValue;
use App\Models\ClusteringRun;
use App\Services\Ai\RunProfilePresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * Riwayat dan hasil run K-Means (FEAT-09/10) untuk mobile, hanya baca.
 */
class ClusteringRunController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate(['status' => ['nullable', Rule::enum(RunStatus::class)]]);

        $runs = ClusteringRun::query()
            ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->latest('id')
            ->paginate(20);

        return ClusteringRunResource::collection($runs);
    }

    public function show(ClusteringRun $run, RunProfilePresenter $presenter): JsonResponse
    {
        $selesai = $run->status === RunStatus::Completed;

        return response()->json([
            'data' => [
                'run' => ClusteringRunResource::make($run)->resolve(),
                'k_scores' => $run->kScores()->orderBy('k')->get()
                    ->map(fn ($s): array => [
                        'k' => $s->k,
                        'silhouette' => $s->silhouette,
                        'inertia' => $s->inertia,
                        'is_selected' => $s->is_selected,
                    ])->all(),
                'profiles' => $selesai ? array_map(fn (array $p): array => [
                    'label' => EnumValue::of($p['label']),
                    'member_count' => $p['anggota'],
                    'member_percent' => $p['persen'],
                    'feature_means' => array_map(fn (array $r): array => ['feature' => $r['nama'], 'value' => $r['nilai']], $p['rataan']),
                    'censored_percent' => $p['tersensor_persen'],
                    'vst_default_percent' => $p['vst_default_persen'],
                    'vst_default_warning' => $p['peringatan_default'],
                ], $presenter->profilCluster($run)) : [],
                'recommendations' => $selesai ? array_map(fn (array $k): array => [
                    'label' => EnumValue::of($k['label']),
                    'vst_hours' => $k['vst_rata'],
                    'backlog_hours' => $k['backlog_rata'],
                    'need_hours' => $k['kebutuhan_jam'],
                    'capacity_hours_per_mechanic' => $k['kapasitas_jam'],
                    'shifts_per_day' => $k['shift'],
                    'mechanics_per_day' => $k['mekanik_per_hari'],
                    'mechanics_per_shift' => $k['mekanik_per_shift'],
                    'contract_mechanics_per_shift' => $k['kontrak'],
                    'gap_vs_contract' => $k['selisih'],
                    'gap_text' => $k['teks_selisih'],
                    'gap_color' => $k['warna_selisih'],
                ], $presenter->kartuRekomendasi($run)) : [],
                'disclaimer' => 'Estimasi deskriptif dari pola historis. K-Means hanya mengelompokkan hari; angka kebutuhan mekanik dihitung rumus kapasitas dari centroid. Bukan prediksi pasti.',
            ],
        ]);
    }

    public function results(ClusteringRun $run): AnonymousResourceCollection
    {
        return ClusteringResultResource::collection(
            $run->results()->with('centroid')->orderBy('period_start')->paginate(50),
        );
    }
}
