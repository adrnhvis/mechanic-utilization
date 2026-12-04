<?php

namespace App\Services\Ai;

use App\Enums\AiErrorCode;

/**
 * Runner tiruan untuk tes dan demo tanpa Python. Mengelompokkan titik menjadi tiga bagian berdasarkan
 * kuantil fitur VST. Output mengikuti kontrak 1.0 agar jalur PHP diuji penuh.
 */
final class FakeKMeansRunner implements KMeansRunner
{
    public function run(array $input): array
    {
        $titik = $input['points'];
        $n = count($titik);
        $minPoints = (int) $input['params']['min_points'];

        if ($n < $minPoints) {
            throw new KMeansRunnerException(
                AiErrorCode::InsufficientData,
                "n_points={$n} < min_points={$minPoints}",
                exitCode: 4,
                details: ['n_points' => $n, 'min_points' => $minPoints],
            );
        }

        $fitur = $input['feature_names'];
        $indexVst = array_search('vst_demand_minutes', $fitur, true);
        $nilaiVst = array_map(fn (array $t): float => (float) $t['values'][$indexVst], $titik);

        $urutan = array_keys($nilaiVst);
        usort($urutan, fn (int $a, int $b): int => $nilaiVst[$a] <=> $nilaiVst[$b]);

        $grup = array_fill(0, $n, 0);
        foreach ($urutan as $posisi => $indeksTitik) {
            $grup[$indeksTitik] = min(2, intdiv($posisi * 3, $n));
        }

        $centroid = [];
        $jumlahFitur = count($fitur);
        $mean = [];
        $scale = [];
        for ($f = 0; $f < $jumlahFitur; $f++) {
            $semua = array_map(fn (array $t): float => (float) $t['values'][$f], $titik);
            $rerata = array_sum($semua) / $n;
            $varian = array_sum(array_map(fn (float $v): float => ($v - $rerata) ** 2, $semua)) / $n;
            $mean[] = round($rerata, 4);
            $scale[] = $varian > 0 ? round(sqrt($varian), 4) : 1.0;
        }

        for ($c = 0; $c < 3; $c++) {
            $anggota = array_keys(array_filter($grup, fn (int $g): bool => $g === $c));
            $rata = [];
            $terskala = [];
            foreach (range(0, $jumlahFitur - 1) as $f) {
                $nilai = array_map(fn (int $i): float => (float) $titik[$i]['values'][$f], $anggota);
                $rerataKelompok = $nilai === [] ? 0.0 : round(array_sum($nilai) / count($nilai), 4);
                $rata[] = $rerataKelompok;
                $terskala[] = round(($rerataKelompok - $mean[$f]) / $scale[$f], 4);
            }
            $centroid[] = [
                'cluster_index' => $c,
                'member_count' => count($anggota),
                'scaled' => $terskala,
                'raw' => $rata,
            ];
        }

        $labels = [];
        foreach ($titik as $i => $t) {
            $labels[] = [
                'id' => $t['id'],
                'cluster_index' => $grup[$i],
                'silhouette_sample' => 0.5,
                'distance_to_centroid' => 0.0,
                'is_outlier' => false,
            ];
        }

        return [
            'schema_version' => '1.0',
            'status' => 'ok',
            'script_version' => 'fake-1.0',
            'sklearn_version' => 'fake',
            'n_points' => $n,
            'used_features' => $fitur,
            'dropped_features' => [],
            'scaler' => ['mean' => $mean, 'scale' => $scale],
            'k_scores' => [['k' => 3, 'silhouette' => 0.5, 'inertia' => 0.0]],
            'selected_k' => 3,
            'selection_reason' => 'max_silhouette',
            'silhouette' => 0.5,
            'quality_flag' => 'ok',
            'centroids' => $centroid,
            'labels' => $labels,
            'correlation' => [],
            'warnings' => ['fake'],
        ];
    }
}
