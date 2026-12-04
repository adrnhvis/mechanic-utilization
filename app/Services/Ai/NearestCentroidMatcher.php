<?php

namespace App\Services\Ai;

use App\Enums\ClusterLabel;
use App\Models\ClusteringRun;

/**
 * Mencocokkan beban baru ke centroid terdekat (PRD §9.7, FEAT-10 bagian d). PHP murni.
 */
final class NearestCentroidMatcher
{
    public function __construct(private readonly CapacityCalculator $kapasitas) {}

    /**
     * @param  array<string, float>  $fitur  nilai fitur satuan asli, kunci = nama fitur
     * @param  array<string, float>  $median  median fitur anggota run, dipakai bila fitur tidak diisi
     */
    public function match(ClusteringRun $run, array $fitur, array $median = []): CapacitySuggestion
    {
        $dipakai = $run->used_features ?? [];
        $mean = $run->scaler_mean ?? [];
        $scale = $run->scaler_scale ?? [];

        $z = [];
        foreach ($dipakai as $i => $nama) {
            $nilai = array_key_exists($nama, $fitur) ? (float) $fitur[$nama] : (float) ($median[$nama] ?? $mean[$i]);
            $z[$i] = $scale[$i] > 0 ? ($nilai - $mean[$i]) / $scale[$i] : 0.0;
        }

        $terdekat = null;
        $jarakTerkecil = INF;
        foreach ($run->centroids()->get() as $centroid) {
            $pusat = $centroid->centroid_scaled;
            $jarak = sqrt(array_sum(array_map(fn (int $i): float => ($z[$i] - (float) $pusat[$i]) ** 2, array_keys($z))));
            if ($jarak < $jarakTerkecil) {
                $jarakTerkecil = $jarak;
                $terdekat = $centroid;
            }
        }

        $risiko = $this->risiko($terdekat, $run, (float) ($fitur['backlog_pending_mo'] ?? $median['backlog_pending_mo'] ?? 0.0));

        return new CapacitySuggestion(
            label: $terdekat->label,
            jarak: round($jarakTerkecil, 4),
            mekanikPerShift: (int) $terdekat->mechanics_per_shift_needed,
            gapVsContract: (int) $terdekat->gap_vs_contract,
            risiko: $risiko,
            diLuarJangkauan: $jarakTerkecil > (float) $terdekat->max_member_distance,
            maxMemberDistance: (float) $terdekat->max_member_distance,
        );
    }

    /**
     * Tinggi jika label Tinggi/Puncak, atau backlog input ≥ P75 backlog anggota run.
     * Sedang jika Normal. Selain itu Rendah (PRD §9.7).
     */
    private function risiko($centroid, ClusteringRun $run, float $backlog): string
    {
        if (in_array($centroid->label, [ClusterLabel::Tinggi, ClusterLabel::Puncak], true)) {
            return 'Tinggi';
        }

        $p75 = $this->p75Backlog($run);
        if ($p75 !== null && $backlog >= $p75) {
            return 'Tinggi';
        }

        if ($centroid->label === ClusterLabel::Normal) {
            return 'Sedang';
        }

        return 'Rendah';
    }

    /** P75 backlog_pending_mo dari seluruh titik run (nilai satuan asli). */
    private function p75Backlog(ClusteringRun $run): ?float
    {
        $indeks = array_search('backlog_pending_mo', $run->used_features ?? [], true);
        if ($indeks === false) {
            return null;
        }

        $nilai = $run->results()->get()->map(fn ($r): float => (float) $r->feature_values[$indeks])->sort()->values()->all();
        if ($nilai === []) {
            return null;
        }

        $posisi = (int) ceil(0.75 * count($nilai)) - 1;

        return $nilai[max(0, $posisi)];
    }
}
