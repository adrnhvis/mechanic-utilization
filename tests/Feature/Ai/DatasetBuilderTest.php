<?php

namespace Tests\Feature\Ai;

use App\Models\DailyWorkload;
use App\Services\Ai\DatasetBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatasetBuilderTest extends TestCase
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
}
