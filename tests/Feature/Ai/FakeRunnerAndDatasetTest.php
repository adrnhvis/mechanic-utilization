<?php

namespace Tests\Feature\Ai;

use App\Enums\AiErrorCode;
use App\Models\DailyWorkload;
use App\Services\Ai\DatasetBuilder;
use App\Services\Ai\FakeKMeansRunner;
use App\Services\Ai\KMeansRunnerException;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FakeRunnerAndDatasetTest extends TestCase
{
    use RefreshDatabase;

    private function hari(int $jumlah, bool $hasData = true, int $mulaiTanggal = 1): void
    {
        for ($d = 0; $d < $jumlah; $d++) {
            $tanggal = CarbonImmutable::create(2026, 11, $mulaiTanggal)->addDays($d);
            DailyWorkload::query()->create([
                'work_date' => $tanggal->toDateString(),
                'period_year' => 2026, 'period_month' => 11, 'iso_year' => 2026, 'iso_week' => 44,
                'has_data' => $hasData, 'active_mo_count' => 5 + $d % 4, 'vst_demand_minutes' => 1000 + $d * 50,
                'backlog_pending_mo' => $d % 3, 'waiting_travel_ratio_bp' => 1000, 'active_mechanic_count' => 4,
                'vst_default_minutes' => 0, 'backlog_vst_minutes' => 0, 'is_censored' => false, 'built_at' => now(),
            ]);
        }
    }

    private function input(int $n, int $minPoints = 20): array
    {
        $titik = [];
        for ($i = 0; $i < $n; $i++) {
            $titik[] = ['id' => '2026-11-0'.($i + 1), 'values' => [5, 1000 + $i * 50, 1, 1000, 4]];
        }

        return [
            'schema_version' => '1.0',
            'params' => ['min_points' => $minPoints, 'k_min' => 2, 'k_max' => 5, 'random_state' => 42, 'n_init' => 10, 'max_iter' => 300, 'tie_tolerance' => 0.02, 'weak_threshold' => 0.25, 'outlier_z' => 3.0],
            'feature_names' => ['active_mo_count', 'vst_demand_minutes', 'backlog_pending_mo', 'waiting_travel_ratio_bp', 'active_mechanic_count'],
            'points' => $titik,
        ];
    }

    public function test_dataset_harian_hanya_hari_berdata_jika_exclude_incomplete(): void
    {
        $this->hari(25);
        $this->hari(3, hasData: false, mulaiTanggal: 26);

        $builder = new DatasetBuilder;
        $dari = CarbonImmutable::create(2026, 11, 1);
        $sampai = CarbonImmutable::create(2026, 11, 30);

        $this->assertCount(25, $builder->build($dari, $sampai, excludeIncomplete: true));
    }

    public function test_dataset_harian_memuat_semua_hari_jika_tidak_dikecualikan(): void
    {
        $this->hari(25);
        $this->hari(3, hasData: false, mulaiTanggal: 26);

        $titik = (new DatasetBuilder)->build(CarbonImmutable::create(2026, 11, 1), CarbonImmutable::create(2026, 11, 30), excludeIncomplete: false);

        $this->assertCount(28, $titik);
    }

    public function test_ac_09_1_n_kurang_dari_minimum_menghasilkan_insufficient_data(): void
    {
        $this->expectException(KMeansRunnerException::class);

        try {
            (new FakeKMeansRunner)->run($this->input(12));
        } catch (KMeansRunnerException $galat) {
            $this->assertSame(AiErrorCode::InsufficientData, $galat->errorCode);
            $this->assertSame(4, $galat->exitCode);
            throw $galat;
        }
    }

    public function test_ac_09_2_fake_menghasilkan_tiga_centroid_berurut_vst_naik(): void
    {
        $hasil = (new FakeKMeansRunner)->run($this->input(30));

        $this->assertSame('ok', $hasil['status']);
        $this->assertSame(3, $hasil['selected_k']);
        $this->assertCount(3, $hasil['centroids']);

        $vst = array_map(fn (array $c): float => $c['raw'][1], $hasil['centroids']);
        $this->assertLessThanOrEqual($vst[1], $vst[0]);
        $this->assertLessThanOrEqual($vst[2], $vst[1]);
    }
}
