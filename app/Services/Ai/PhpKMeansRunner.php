<?php

namespace App\Services\Ai;

use App\Enums\AiErrorCode;
use KMeans\Cluster;
use KMeans\Space;

/**
 * Mesin K-Means v2 berbasis PHP (bdelespierre/php-kmeans). Menghasilkan kontrak keluaran
 * schema 1.0 yang sama dengan skrip Python agar penyimpanan dan tampilan hasil tidak berubah.
 *
 * Perbedaan utama: tidak ada pemenang otomatis. Pemanggil dapat mengirim params.k_fixed
 * (k pilihan manusia); bila tidak, mesin memilih silhouette tertinggi seperti mesin lama.
 */
final class PhpKMeansRunner implements KMeansRunner
{
    public const SCRIPT_VERSION = '2.0.0';

    private const SCHEMA_VERSION = '1.0';

    private const MAX_ITER = 300;

    public function run(array $input): array
    {
        $this->validasi($input);

        $params = $input['params'];
        $fitur = array_values($input['feature_names']);
        $titik = $input['points'];
        $n = count($titik);
        $minPoints = (int) ($params['min_points'] ?? 1);

        if ($n < $minPoints) {
            throw new KMeansRunnerException(
                AiErrorCode::InsufficientData,
                "n_points={$n} < min_points={$minPoints}",
                4,
                ['n_points' => $n, 'min_points' => $minPoints],
            );
        }

        $siap = $this->siapkanData($titik, $fitur);
        $Z = $siap['scaled'];

        $kMin = max(2, (int) ($params['k_min'] ?? 2));
        $kMax = min((int) ($params['k_max'] ?? 5), $n - 1);

        if ($kMax < $kMin) {
            throw new KMeansRunnerException(
                AiErrorCode::InsufficientData,
                "k_max_effective={$kMax} < k_min={$kMin}",
                4,
                ['n_points' => $n],
            );
        }

        $randomState = (int) ($params['random_state'] ?? 42);
        $nInit = max(1, (int) ($params['n_init'] ?? 10));
        $tie = (float) ($params['tie_tolerance'] ?? 0.02);
        $weak = (float) ($params['weak_threshold'] ?? 0.25);
        $outlierZ = (float) ($params['outlier_z'] ?? 3.0);

        $kFixed = isset($params['k_fixed']) && $params['k_fixed'] !== null ? (int) $params['k_fixed'] : null;

        if ($kFixed !== null && ($kFixed < $kMin || $kFixed > $kMax)) {
            throw new KMeansRunnerException(
                AiErrorCode::InvalidInput,
                "k_fixed={$kFixed} di luar rentang {$kMin}..{$kMax}",
                3,
            );
        }

        $skor = [];
        $inersia = [];
        $modelPerK = [];

        foreach (range($kMin, $kMax) as $k) {
            [$anggota, $centroid, $inertia] = $this->latih($Z, $k, $nInit, $randomState + ($k * 1000));
            $skor[$k] = $this->silhouette($Z, $anggota);
            $inersia[$k] = $inertia;
            $modelPerK[$k] = [$anggota, $centroid];
        }

        $kTerpilih = $kFixed ?? $this->pilihK($skor, $tie);
        $alasan = match (true) {
            $kFixed !== null => 'manual',
            $kTerpilih === array_search(max($skor), $skor, true) => 'max_silhouette',
            default => 'tie_smaller_k',
        };

        [$anggota, $centroid] = $modelPerK[$kTerpilih];
        $sampel = $this->silhouetteSampel($Z, $anggota);
        $silhouette = $skor[$kTerpilih];

        $baris = [];
        $rawCentroid = [];
        foreach ($centroid as $indeks => $koordinat) {
            $anggotaKlaster = array_keys(array_filter($anggota, fn (int $a): bool => $a === $indeks));
            $rawCentroid[$indeks] = $this->rataKoordinat($siap['rawDipakai'], $anggotaKlaster);
            $baris[] = [
                'cluster_index' => $indeks,
                'member_count' => count($anggotaKlaster),
                'scaled' => array_map(fn (float $v): float => round($v, 4), $koordinat),
                'raw' => array_map(fn (float $v): float => round($v, 4), $rawCentroid[$indeks]),
            ];
        }

        $labels = [];
        foreach ($titik as $i => $t) {
            $klaster = $anggota[$i];
            $jarak = $this->jarak($Z[$i], $centroid[$klaster]);
            $labels[] = [
                'id' => $t['id'],
                'cluster_index' => $klaster,
                'silhouette_sample' => round($sampel[$i], 4),
                'distance_to_centroid' => round($jarak, 4),
                'is_outlier' => $this->isOutlier($Z[$i], $outlierZ),
            ];
        }

        return [
            'schema_version' => self::SCHEMA_VERSION,
            'status' => 'ok',
            'script_version' => self::SCRIPT_VERSION,
            'sklearn_version' => 'php-kmeans 2.2',
            'n_points' => $n,
            'used_features' => $siap['usedFeatures'],
            'dropped_features' => $siap['droppedFeatures'],
            'scaler' => [
                'mean' => array_map(fn (float $v): float => round($v, 4), $siap['mean']),
                'scale' => array_map(fn (float $v): float => round($v, 4), $siap['scale']),
            ],
            'k_scores' => array_map(
                fn (int $k): array => [
                    'k' => $k,
                    'silhouette' => round($skor[$k], 4),
                    'inertia' => round($inersia[$k], 4),
                ],
                array_keys($skor),
            ),
            'selected_k' => $kTerpilih,
            'selection_reason' => $alasan,
            'silhouette' => round($silhouette, 4),
            'quality_flag' => $silhouette < $weak ? 'weak' : 'ok',
            'centroids' => $baris,
            'labels' => $labels,
            'correlation' => [],
            'warnings' => [],
        ];
    }

    /**
     * Perbandingan kandidat k tanpa memilih pemenang. Dipakai halaman K-Means v2
     * sebelum pengguna menentukan sendiri nilai k.
     *
     * @param  list<array{id: string, values: list<float>}>  $titik
     * @param  list<string>  $fitur
     * @return array{used_features: list<string>, dropped_features: list<string>, n_points: int, k_scores: list<array{k: int, silhouette: float, inertia: float}>}
     */
    public function compare(array $titik, array $fitur, int $kMin, int $kMax, int $randomState = 42, int $nInit = 5): array
    {
        if ($titik === []) {
            throw new KMeansRunnerException(AiErrorCode::InsufficientData, 'Tidak ada titik data.', 4);
        }

        $siap = $this->siapkanData($titik, $fitur);
        $n = count($titik);
        $kMax = min($kMax, $n - 1);
        $kMin = max(2, $kMin);

        if ($kMax < $kMin) {
            throw new KMeansRunnerException(AiErrorCode::InsufficientData, "k_max_effective={$kMax} < k_min={$kMin}", 4);
        }

        $skor = [];
        foreach (range($kMin, $kMax) as $k) {
            [$anggota, , $inertia] = $this->latih($siap['scaled'], $k, $nInit, $randomState + ($k * 1000));
            $skor[] = [
                'k' => $k,
                'silhouette' => round($this->silhouette($siap['scaled'], $anggota), 4),
                'inertia' => round($inertia, 4),
            ];
        }

        return [
            'used_features' => $siap['usedFeatures'],
            'dropped_features' => $siap['droppedFeatures'],
            'n_points' => $n,
            'k_scores' => $skor,
        ];
    }

    /** @param  array<string, mixed>  $input */
    private function validasi(array $input): void
    {
        if (($input['schema_version'] ?? null) !== self::SCHEMA_VERSION) {
            throw new KMeansRunnerException(AiErrorCode::InvalidInput, 'schema_version tidak didukung', 3);
        }

        foreach (['params', 'feature_names', 'points'] as $kunci) {
            if (! array_key_exists($kunci, $input)) {
                throw new KMeansRunnerException(AiErrorCode::InvalidInput, "field '{$kunci}' tidak ada", 3);
            }
        }

        $jumlah = count($input['feature_names']);
        foreach ($input['points'] as $titik) {
            if (count($titik['values'] ?? []) !== $jumlah) {
                throw new KMeansRunnerException(AiErrorCode::InvalidInput, "jumlah nilai titik {$titik['id']} tidak sama dengan fitur", 3);
            }
        }
    }

    /**
     * Standarisasi z-score per fitur. Fitur dengan simpangan baku nol dibuang karena
     * tidak memberi informasi pengelompokan.
     *
     * @param  list<array{id: string, values: list<float>}>  $titik
     * @param  list<string>  $fitur
     * @return array{scaled: list<list<float>>, rawDipakai: list<list<float>>, mean: list<float>, scale: list<float>, usedFeatures: list<string>, droppedFeatures: list<string>}
     */
    private function siapkanData(array $titik, array $fitur): array
    {
        $n = count($titik);
        $jumlahFitur = count($fitur);

        $mean = [];
        $scale = [];
        $dipakai = [];
        $dibuang = [];

        for ($f = 0; $f < $jumlahFitur; $f++) {
            $nilai = array_map(fn (array $t): float => (float) $t['values'][$f], $titik);
            $rerata = array_sum($nilai) / $n;
            $varian = array_sum(array_map(fn (float $v): float => ($v - $rerata) ** 2, $nilai)) / $n;
            $simpangan = sqrt($varian);

            if ($simpangan <= 0.0) {
                $dibuang[] = $fitur[$f];

                continue;
            }

            $dipakai[] = $f;
            $mean[] = $rerata;
            $scale[] = $simpangan;
        }

        if (count($dipakai) < 2) {
            throw new KMeansRunnerException(
                AiErrorCode::ZeroVariance,
                'fitur tersisa kurang dari 2',
                4,
                ['dropped_features' => $dibuang],
            );
        }

        $scaled = [];
        $rawDipakai = [];
        foreach ($titik as $t) {
            $barisSkala = [];
            $barisMentah = [];
            foreach ($dipakai as $posisi => $indeksFitur) {
                $mentah = (float) $t['values'][$indeksFitur];
                $barisMentah[] = $mentah;
                $barisSkala[] = ($mentah - $mean[$posisi]) / $scale[$posisi];
            }
            $scaled[] = $barisSkala;
            $rawDipakai[] = $barisMentah;
        }

        return [
            'scaled' => $scaled,
            'rawDipakai' => $rawDipakai,
            'mean' => $mean,
            'scale' => $scale,
            'usedFeatures' => array_map(fn (int $i): string => $fitur[$i], $dipakai),
            'droppedFeatures' => $dibuang,
        ];
    }

    /**
     * Jalankan php-kmeans beberapa kali (n_init) dan ambil inersia terkecil.
     *
     * @param  list<list<float>>  $Z
     * @return array{0: list<int>, 1: list<list<float>>, 2: float}
     */
    private function latih(array $Z, int $k, int $nInit, int $seed): array
    {
        $terbaik = null;

        for ($init = 0; $init < $nInit; $init++) {
            $ruang = new Space(count($Z[0]));

            // mt_srand membuat inisialisasi k-means++ dapat diulang untuk parameter yang sama.
            mt_srand($seed + $init);
            Space::setRng(fn (): int => mt_rand());

            foreach ($Z as $i => $koordinat) {
                $ruang->addPoint($koordinat, ['indeks' => $i]);
            }

            /** @var array<int, Cluster> $klaster */
            $klaster = $ruang->solve($k, null, Cluster::INIT_KMEANS_PLUS_PLUS);
            $klaster = $this->pastikanKCluster($ruang, array_values($klaster), $k, $Z);
            $this->konvergen($klaster);

            [$anggota, $centroid] = $this->bacaKlaster($klaster, $Z);
            $inertia = $this->inersia($Z, $anggota, $centroid);

            if ($terbaik === null || $inertia < $terbaik[2]) {
                $terbaik = [$anggota, $centroid, $inertia];
            }
        }

        return [$terbaik[0], $terbaik[1], $terbaik[2]];
    }

    /**
     * Paket tidak menjamin jumlah cluster sama dengan k dan bisa menyisakan cluster kosong.
     * Cluster kosong diisi dengan titik terjauh dari centroidnya agar hasil tetap k cluster.
     *
     * @param  array<int, Cluster>  $klaster
     * @param  list<list<float>>  $Z
     * @return array<int, Cluster>
     */
    private function pastikanKCluster(Space $ruang, array $klaster, int $k, array $Z): array
    {
        while (count($klaster) < $k) {
            $klaster[] = new Cluster($ruang, $Z[0]);
        }

        for ($guard = 0; $guard < $k * 4; $guard++) {
            $kosong = null;
            foreach ($klaster as $indeks => $c) {
                if (count($c) === 0) {
                    $kosong = $indeks;

                    break;
                }
            }

            if ($kosong === null) {
                break;
            }

            $donor = null;
            $titikDonor = null;
            $jarakMaks = -1.0;

            foreach ($klaster as $indeks => $c) {
                if ($indeks === $kosong || count($c) < 2) {
                    continue;
                }

                foreach ($c as $titik) {
                    $jarak = $titik->getDistanceWith($c, false);
                    if ($jarak > $jarakMaks) {
                        $jarakMaks = $jarak;
                        $donor = $c;
                        $titikDonor = $titik;
                    }
                }
            }

            if ($donor === null || $titikDonor === null) {
                break;
            }

            $donor->detach($titikDonor);
            $klaster[$kosong]->attach($titikDonor);
            $donor->updateCentroid();
            $klaster[$kosong]->updateCentroid();
        }

        return $klaster;
    }

    /**
     * Iterasi assignment–update sampai stabil. Titik tidak dipindahkan bila klaster asalnya
     * tinggal satu anggota, sehingga tidak ada cluster yang menjadi kosong.
     *
     * @param  array<int, Cluster>  $klaster
     */
    private function konvergen(array $klaster, int $maxIter = self::MAX_ITER): void
    {
        for ($iter = 0; $iter < $maxIter; $iter++) {
            $pindah = [];

            foreach ($klaster as $indeks => $klasterAsal) {
                if (count($klasterAsal) < 2) {
                    continue;
                }

                foreach ($klasterAsal as $titik) {
                    $tujuan = $indeks;
                    $jarakMin = $titik->getDistanceWith($klasterAsal, false);
                    foreach ($klaster as $lainnya => $c) {
                        if ($lainnya === $indeks) {
                            continue;
                        }

                        $jarak = $titik->getDistanceWith($c, false);
                        if ($jarak < $jarakMin) {
                            $jarakMin = $jarak;
                            $tujuan = $lainnya;
                        }
                    }

                    if ($tujuan !== $indeks) {
                        $pindah[] = [$indeks, $tujuan, $titik];
                    }
                }
            }

            if ($pindah === []) {
                return;
            }

            foreach ($pindah as [$asal, $tujuan, $titik]) {
                $klaster[$asal]->detach($titik);
                $klaster[$tujuan]->attach($titik);
            }

            foreach ($klaster as $c) {
                $c->updateCentroid();
            }
        }
    }

    /**
     * @param  array<int, Cluster>  $klaster
     * @param  list<list<float>>  $Z
     * @return array{0: list<int>, 1: list<list<float>>}
     */
    private function bacaKlaster(array $klaster, array $Z): array
    {
        $anggota = array_fill(0, count($Z), 0);
        $centroid = [];

        foreach ($klaster as $indeks => $c) {
            $centroid[$indeks] = array_map(fn ($v): float => (float) $v, $c->getCoordinates());
            foreach ($c as $titik) {
                $anggota[(int) $titik->toArray()['data']['indeks']] = $indeks;
            }
        }

        ksort($centroid);

        return [$anggota, array_values($centroid)];
    }

    /**
     * @param  list<list<float>>  $Z
     * @param  list<int>  $anggota
     * @param  list<list<float>>  $centroid
     */
    private function inersia(array $Z, array $anggota, array $centroid): float
    {
        $total = 0.0;
        foreach ($Z as $i => $baris) {
            $total += $this->jarakKuadrat($baris, $centroid[$anggota[$i]]);
        }

        return $total;
    }

    /**
     * @param  list<list<float>>  $Z
     * @param  list<int>  $anggota
     */
    private function silhouette(array $Z, array $anggota): float
    {
        $sampel = $this->silhouetteSampel($Z, $anggota);

        return $sampel === [] ? 0.0 : array_sum($sampel) / count($sampel);
    }

    /**
     * @param  list<list<float>>  $Z
     * @param  list<int>  $anggota
     * @return list<float>
     */
    private function silhouetteSampel(array $Z, array $anggota): array
    {
        $n = count($Z);
        $kelompok = [];
        foreach ($anggota as $i => $klaster) {
            $kelompok[$klaster][] = $i;
        }

        $sampel = [];
        for ($i = 0; $i < $n; $i++) {
            $sendiri = $kelompok[$anggota[$i]];
            if (count($sendiri) <= 1) {
                $sampel[] = 0.0;

                continue;
            }

            $jarakSendiri = 0.0;
            foreach ($sendiri as $j) {
                if ($j !== $i) {
                    $jarakSendiri += $this->jarak($Z[$i], $Z[$j]);
                }
            }
            $a = $jarakSendiri / (count($sendiri) - 1);

            $b = INF;
            foreach ($kelompok as $klaster => $anggotaLain) {
                if ($klaster === $anggota[$i]) {
                    continue;
                }

                $jarakLain = 0.0;
                foreach ($anggotaLain as $j) {
                    $jarakLain += $this->jarak($Z[$i], $Z[$j]);
                }
                $b = min($b, $jarakLain / count($anggotaLain));
            }

            if (! is_finite($b)) {
                $sampel[] = 0.0;

                continue;
            }

            $pembagi = max($a, $b);
            $sampel[] = $pembagi <= 0.0 ? 0.0 : ($b - $a) / $pembagi;
        }

        return $sampel;
    }

    /** @param  array<int, float>  $skor */
    private function pilihK(array $skor, float $tie): int
    {
        $terbaik = max($skor);

        return min(array_keys(array_filter($skor, fn (float $s): bool => $terbaik - $s <= $tie)));
    }

    /**
     * @param  list<list<float>>  $mentah
     * @param  list<int>  $anggota
     * @return list<float>
     */
    private function rataKoordinat(array $mentah, array $anggota): array
    {
        if ($anggota === []) {
            return array_fill(0, count($mentah[0] ?? []), 0.0);
        }

        $hasil = array_fill(0, count($mentah[0]), 0.0);
        foreach ($anggota as $i) {
            foreach ($mentah[$i] as $f => $nilai) {
                $hasil[$f] += $nilai;
            }
        }

        return array_map(fn (float $v): float => $v / count($anggota), $hasil);
    }

    /** @param  list<float>  $a */
    private function jarak(array $a, array $b): float
    {
        return sqrt($this->jarakKuadrat($a, $b));
    }

    /** @param  list<float>  $a */
    private function jarakKuadrat(array $a, array $b): float
    {
        $total = 0.0;
        foreach ($a as $i => $nilai) {
            $total += ($nilai - $b[$i]) ** 2;
        }

        return $total;
    }

    /** @param  list<float>  $baris */
    private function isOutlier(array $baris, float $batas): bool
    {
        foreach ($baris as $nilai) {
            if (abs($nilai) > $batas) {
                return true;
            }
        }

        return false;
    }
}
