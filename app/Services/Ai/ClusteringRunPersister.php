<?php

namespace App\Services\Ai;

use App\Enums\ClusterLabel;
use App\Enums\RunStatus;
use App\Models\ClusteringCentroid;
use App\Models\ClusteringKScore;
use App\Models\ClusteringResult;
use App\Models\ClusteringRun;
use Illuminate\Support\Facades\DB;

/**
 * Menyimpan hasil satu run K-Means dalam satu transaksi (FEAT-09 bagian e, langkah 5–7).
 */
final class ClusteringRunPersister
{
    public function __construct(
        private readonly ClusterLabeler $labeler,
        private readonly CapacityCalculator $kapasitas,
    ) {}

    /**
     * @param  array<string, mixed>  $keluaran  keluaran mesin K-Means (sudah tervalidasi schema 1.0)
     * @param  list<array<string, mixed>>  $dataset  titik dari DatasetBuilder, urut sama dengan input
     * @param  array<string, mixed>  $pengaturan  snapshot settings kapasitas
     */
    public function simpan(ClusteringRun $run, array $keluaran, array $dataset, array $pengaturan): ClusteringRun
    {
        return DB::transaction(function () use ($run, $keluaran, $dataset, $pengaturan): ClusteringRun {
            $k = (int) $keluaran['selected_k'];
            $centroidSkor = array_values($keluaran['centroids']);

            $idxMo = array_search('active_mo_count', $keluaran['used_features'], true);
            $indeksKeLabel = $this->labeler->rank(array_map(
                fn (array $c): array => [
                    'cluster_index' => (int) $c['cluster_index'],
                    'mean_vst' => $this->rataVst($dataset, $keluaran['labels'], (int) $c['cluster_index']),
                    'mean_mo' => $idxMo === false ? 0.0 : (float) $c['raw'][$idxMo],
                ],
                $centroidSkor,
            ));

            foreach ($keluaran['k_scores'] as $skor) {
                ClusteringKScore::query()->create([
                    'clustering_run_id' => $run->id,
                    'k' => (int) $skor['k'],
                    'silhouette' => (float) $skor['silhouette'],
                    'inertia' => (float) $skor['inertia'],
                    'is_selected' => (int) $skor['k'] === $k,
                ]);
            }

            $idCentroid = [];
            foreach ($centroidSkor as $c) {
                $indeks = (int) $c['cluster_index'];
                $label = $indeksKeLabel[$indeks];
                $anggota = array_values(array_filter(
                    $keluaran['labels'],
                    fn (array $l): bool => (int) $l['cluster_index'] === $indeks,
                ));
                $idsAnggota = array_column($anggota, 'id');
                $baris = array_values(array_filter($dataset, fn (array $t): bool => in_array($t['id'], $idsAnggota, true)));

                $meanVst = $this->rata(array_column($baris, 'vst_demand_minutes'));
                $meanBacklog = $this->rata(array_column($baris, 'backlog_vst_minutes'));
                $kebutuhan = (int) round($meanVst + $meanBacklog);
                $hitung = $this->kapasitas->calculate($kebutuhan, $pengaturan);

                $defaultVst = array_sum(array_column($baris, 'vst_default_minutes'));
                $totalVst = array_sum(array_column($baris, 'vst_demand_minutes'));
                $tersensor = count(array_filter($baris, fn (array $t): bool => $t['is_censored']));

                $centroid = ClusteringCentroid::query()->create([
                    'clustering_run_id' => $run->id,
                    'cluster_index' => $indeks,
                    'label_rank' => array_search($label, ClusterLabel::forK($k), true) + 1,
                    'label' => $label,
                    'member_count' => (int) $c['member_count'],
                    'centroid_scaled' => $c['scaled'],
                    'centroid_raw' => $c['raw'],
                    'mean_vst_demand_minutes' => (int) round($meanVst),
                    'mean_backlog_vst_minutes' => (int) round($meanBacklog),
                    'need_minutes' => $kebutuhan,
                    'mechanics_per_day_needed' => $hitung['mechanics_per_day_needed'],
                    'mechanics_per_shift_needed' => $hitung['mechanics_per_shift_needed'],
                    'contract_mechanics_per_shift' => $hitung['contract_mechanics_per_shift'],
                    'gap_vs_contract' => $hitung['gap_vs_contract'],
                    'censored_share_bp' => $baris === [] ? 0 : (int) round(10000 * $tersensor / count($baris)),
                    'default_vst_share_bp' => $totalVst > 0 ? (int) round(10000 * $defaultVst / $totalVst) : 0,
                    'max_member_distance' => $this->jarakMaks($keluaran['labels'], $indeks),
                ]);
                $idCentroid[$indeks] = $centroid->id;
            }

            $peta = [];
            foreach ($dataset as $t) {
                $peta[$t['id']] = $t;
            }

            foreach ($keluaran['labels'] as $l) {
                $titik = $peta[$l['id']] ?? null;
                if ($titik === null) {
                    continue;
                }

                ClusteringResult::query()->create([
                    'clustering_run_id' => $run->id,
                    'clustering_centroid_id' => $idCentroid[(int) $l['cluster_index']],
                    'period_key' => $titik['id'],
                    'period_start' => $titik['work_date'],
                    'period_end' => $titik['work_date'],
                    'feature_values' => $titik['values'],
                    'silhouette_sample' => (float) $l['silhouette_sample'],
                    'distance_to_centroid' => (float) $l['distance_to_centroid'],
                    'is_censored' => (bool) $titik['is_censored'],
                    'is_outlier' => (bool) $l['is_outlier'],
                ]);
            }

            $run->forceFill([
                'status' => RunStatus::Completed,
                'used_features' => $keluaran['used_features'],
                'dropped_features' => $keluaran['dropped_features'],
                'n_points' => (int) $keluaran['n_points'],
                'selected_k' => $k,
                'selection_reason' => $keluaran['selection_reason'],
                'silhouette' => (float) $keluaran['silhouette'],
                'quality_flag' => $keluaran['quality_flag'],
                'scaler_mean' => $keluaran['scaler']['mean'],
                'scaler_scale' => $keluaran['scaler']['scale'],
                'warnings' => $keluaran['warnings'],
                'schema_version' => $keluaran['schema_version'],
                'script_version' => $keluaran['script_version'],
                'sklearn_version' => $keluaran['sklearn_version'],
                'finished_at' => now(),
            ])->save();

            return $run->refresh();
        });
    }

    /** @param  list<array<string, mixed>>  $dataset */
    private function rataVst(array $dataset, array $labels, int $indeks): float
    {
        $ids = array_column(array_filter($labels, fn (array $l): bool => (int) $l['cluster_index'] === $indeks), 'id');
        $nilai = array_column(array_filter($dataset, fn (array $t): bool => in_array($t['id'], $ids, true)), 'vst_demand_minutes');

        return $this->rata($nilai);
    }

    /** @param  list<int|float>  $nilai */
    private function rata(array $nilai): float
    {
        return $nilai === [] ? 0.0 : array_sum($nilai) / count($nilai);
    }

    private function jarakMaks(array $labels, int $indeks): float
    {
        $jarak = array_map(
            fn (array $l): float => (float) $l['distance_to_centroid'],
            array_filter($labels, fn (array $l): bool => (int) $l['cluster_index'] === $indeks),
        );

        return $jarak === [] ? 0.0 : max($jarak);
    }
}
