<?php

namespace Tests\Unit\Ai;

use App\Enums\AiErrorCode;
use App\Services\Ai\KMeansRunnerException;
use App\Services\Ai\PhpKMeansRunner;
use Tests\TestCase;

class PhpKMeansRunnerTest extends TestCase
{
    /**
     * Tiga kelompok hari yang terpisah jelas pada tiga fitur.
     *
     * @return list<array{id: string, values: list<float>}>
     */
    private function titik(int $n = 30): array
    {
        $titik = [];
        for ($i = 0; $i < $n; $i++) {
            $grup = $i % 3;
            $titik[] = [
                'id' => '2026-11-'.str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT),
                'values' => [
                    5.0 + ($grup * 20) + ($i % 2) * 0.5,
                    1000.0 + ($grup * 800) + ($i % 3) * 10,
                    (float) ($grup + 1),
                ],
            ];
        }

        return $titik;
    }

    /** @param  array<string, mixed>  $params */
    private function input(array $params = [], ?array $titik = null): array
    {
        return [
            'schema_version' => '1.0',
            'run_uuid' => 'uji-1',
            'params' => array_merge([
                'k_min' => 2,
                'k_max' => 5,
                'random_state' => 42,
                'n_init' => 5,
                'max_iter' => 300,
                'tie_tolerance' => 0.02,
                'weak_threshold' => 0.25,
                'min_points' => 20,
                'outlier_z' => 3.0,
            ], $params),
            'feature_names' => ['active_mo_count', 'vst_demand_minutes', 'backlog_pending_mo'],
            'points' => $titik ?? $this->titik(),
        ];
    }

    public function test_mesin_php_memakai_k_pilihan_pengguna(): void
    {
        $hasil = app(PhpKMeansRunner::class)->run($this->input(['k_fixed' => 2]));

        $this->assertSame('1.0', $hasil['schema_version']);
        $this->assertSame(2, $hasil['selected_k']);
        $this->assertSame('manual', $hasil['selection_reason']);
        $this->assertCount(2, $hasil['centroids']);
        $this->assertCount(30, $hasil['labels']);
        $this->assertSame(30, $hasil['n_points']);
        $this->assertCount(4, $hasil['k_scores']);
        $this->assertSame(0, $hasil['centroids'][0]['cluster_index']);
    }

    public function test_tanpa_k_pilihan_mesin_memilih_silhouette_tertinggi(): void
    {
        $hasil = app(PhpKMeansRunner::class)->run($this->input());

        $this->assertContains($hasil['selection_reason'], ['max_silhouette', 'tie_smaller_k']);
        $this->assertContains($hasil['selected_k'], [2, 3, 4, 5]);
    }

    public function test_hasil_dapat_diulang_dengan_parameter_yang_sama(): void
    {
        $runner = app(PhpKMeansRunner::class);

        $pertama = $runner->run($this->input(['k_fixed' => 3]));
        $kedua = $runner->run($this->input(['k_fixed' => 3]));

        $this->assertSame($pertama['selected_k'], $kedua['selected_k']);
        $this->assertSame($pertama['silhouette'], $kedua['silhouette']);
        $this->assertSame($pertama['centroids'], $kedua['centroids']);
        $this->assertSame($pertama['labels'], $kedua['labels']);
    }

    public function test_data_kurang_dari_minimum_ditolak(): void
    {
        $this->expectException(KMeansRunnerException::class);

        try {
            app(PhpKMeansRunner::class)->run($this->input([], $this->titik(10)));
        } catch (KMeansRunnerException $galat) {
            $this->assertSame(AiErrorCode::InsufficientData, $galat->errorCode);

            throw $galat;
        }
    }

    public function test_fitur_konstan_dibuang_dan_tersisa_kurang_dua_ditolak(): void
    {
        $titik = array_map(fn (array $t): array => [
            'id' => $t['id'],
            'values' => [$t['values'][0], 7.0, 7.0],
        ], $this->titik());

        $this->expectException(KMeansRunnerException::class);

        try {
            app(PhpKMeansRunner::class)->run($this->input([], $titik));
        } catch (KMeansRunnerException $galat) {
            $this->assertSame(AiErrorCode::ZeroVariance, $galat->errorCode);
            $this->assertSame(['vst_demand_minutes', 'backlog_pending_mo'], $galat->details['dropped_features']);

            throw $galat;
        }
    }

    public function test_k_pilihan_di_luar_rentang_ditolak(): void
    {
        $this->expectException(KMeansRunnerException::class);

        try {
            app(PhpKMeansRunner::class)->run($this->input(['k_fixed' => 9]));
        } catch (KMeansRunnerException $galat) {
            $this->assertSame(AiErrorCode::InvalidInput, $galat->errorCode);

            throw $galat;
        }
    }

    public function test_inersia_tidak_naik_saat_k_bertambah(): void
    {
        $skor = app(PhpKMeansRunner::class)->compare($this->titik(), ['active_mo_count', 'vst_demand_minutes', 'backlog_pending_mo'], 2, 5)['k_scores'];

        $this->assertCount(4, $skor);

        foreach ($skor as $i => $baris) {
            if ($i === 0) {
                continue;
            }

            $this->assertLessThanOrEqual($skor[$i - 1]['inertia'], $baris['inertia']);
        }
    }

    public function test_perbandingan_tidak_memilih_pemenang(): void
    {
        $hasil = app(PhpKMeansRunner::class)->compare($this->titik(), ['active_mo_count', 'vst_demand_minutes', 'backlog_pending_mo'], 2, 4);

        $this->assertArrayNotHasKey('selected_k', $hasil);
        $this->assertSame(30, $hasil['n_points']);
    }
}
