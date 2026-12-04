<?php

namespace App\Services\Ai;

use App\Enums\ClusterLabel;

/**
 * Pelabelan deterministik centroid (PRD §9.7). Urut: mean VST naik, lalu mean MO aktif naik, lalu indeks cluster naik.
 */
final class ClusterLabeler
{
    /**
     * @param  list<array{cluster_index: int, mean_vst: float, mean_mo: float}>  $centroids
     * @return array<int, ClusterLabel> kunci = cluster_index, nilai = label
     */
    public function rank(array $centroids): array
    {
        $urut = $centroids;
        usort($urut, fn (array $a, array $b): int => [$a['mean_vst'], $a['mean_mo'], $a['cluster_index']]
            <=> [$b['mean_vst'], $b['mean_mo'], $b['cluster_index']]);

        $label = ClusterLabel::forK(count($urut));

        $hasil = [];
        foreach ($urut as $posisi => $centroid) {
            $hasil[$centroid['cluster_index']] = $label[$posisi];
        }

        return $hasil;
    }
}
