<?php

namespace App\Services\Ai;

use App\Models\ClusteringRun;

/**
 * Menyusun profil cluster dan kartu rekomendasi kapasitas dari centroid satu run.
 * Dipakai halaman Hasil Analisis (FEAT-10) dan API mobile (FEAT-11) agar angkanya identik.
 */
final class RunProfilePresenter
{
    /** Kapasitas efektif satu mekanik per hari (menit) dari snapshot run: H x S x U*. */
    public function kapasitasMenit(ClusteringRun $run): int
    {
        $s = $run->settings_snapshot ?? [];

        return intdiv(
            (int) ($s['minutes_per_shift'] ?? 480) * (int) ($s['shifts_per_day'] ?? 3) * (int) ($s['target_utilization_bp'] ?? 8000),
            10000,
        );
    }

    /** @return list<array<string, mixed>> */
    public function profilCluster(ClusteringRun $run): array
    {
        $fitur = $run->used_features ?? [];

        return $run->centroids()->orderBy('label_rank')->get()->map(function ($c) use ($run, $fitur): array {
            $raw = $c->centroid_raw;
            $rataan = [];
            foreach ($fitur as $i => $nama) {
                $rataan[] = ['nama' => $nama, 'nilai' => $raw[$i] ?? null];
            }

            return [
                'label' => $c->label,
                'anggota' => $c->member_count,
                'persen' => $run->n_points > 0 ? round(100 * $c->member_count / $run->n_points) : 0,
                'rataan' => $rataan,
                'tersensor_persen' => round($c->censored_share_bp / 100, 1),
                'vst_default_persen' => round($c->default_vst_share_bp / 100, 1),
                'peringatan_default' => $c->default_vst_share_bp > 3000,
            ];
        })->all();
    }

    /** @return list<array<string, mixed>> */
    public function kartuRekomendasi(ClusteringRun $run): array
    {
        $kapasitasMenit = $this->kapasitasMenit($run);

        return $run->centroids()->orderBy('label_rank')->get()->map(function ($c) use ($run, $kapasitasMenit): array {
            $selisih = (int) $c->gap_vs_contract;

            return [
                'label' => $c->label,
                'vst_rata' => round($c->mean_vst_demand_minutes / 60, 2),
                'backlog_rata' => round($c->mean_backlog_vst_minutes / 60, 2),
                'kebutuhan_jam' => round($c->need_minutes / 60, 2),
                'kapasitas_jam' => round($kapasitasMenit / 60, 2),
                'shift' => (int) ($run->settings_snapshot['shifts_per_day'] ?? 3),
                'mekanik_per_hari' => $c->mechanics_per_day_needed,
                'mekanik_per_shift' => $c->mechanics_per_shift_needed,
                'kontrak' => $c->contract_mechanics_per_shift,
                'selisih' => $selisih,
                'teks_selisih' => match (true) {
                    $selisih > 0 => "Kurang {$selisih} mekanik/shift",
                    $selisih === 0 => 'Sesuai kontrak',
                    default => 'Lebih '.abs($selisih).' mekanik/shift',
                },
                'warna_selisih' => match (true) {
                    $selisih > 0 => 'danger',
                    $selisih === 0 => 'success',
                    default => 'gray',
                },
            ];
        })->all();
    }
}
