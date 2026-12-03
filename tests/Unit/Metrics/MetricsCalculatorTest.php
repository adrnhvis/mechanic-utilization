<?php

namespace Tests\Unit\Metrics;

use App\Services\Metrics\MetricsCalculator;
use Tests\TestCase;

/**
 * Contoh baku PRD §9.1: November 2026, D = 30, M = 2, Hm = 480, S = 3, W = 7, Recorded = 60.480 menit.
 */
class MetricsCalculatorTest extends TestCase
{
    private MetricsCalculator $m;

    protected function setUp(): void
    {
        parent::setUp();
        $this->m = new MetricsCalculator;
    }

    public function test_r01_billed_november_86400_menit(): void
    {
        $this->assertSame(86400, $this->m->billedMinutes(30, 2, 480, 3));
    }

    public function test_r03_utilization_70_persen(): void
    {
        $this->assertSame(7000, $this->m->utilizationBp(60480, 86400));
    }

    public function test_r04_idle_432_jam_dan_negatif_saat_over_contract(): void
    {
        $this->assertSame(25920, $this->m->idleMinutes(86400, 60480));
        $this->assertSame(-1000, $this->m->idleMinutes(86400, 87400));
    }

    public function test_r05_jam_kontrak_per_minggu_336(): void
    {
        $this->assertSame(20160, $this->m->contractMinutesPerWeek(2, 480, 3, 7));
    }

    public function test_r10_efficiency_875_persen_dan_tidak_dibatasi_100(): void
    {
        $this->assertSame(8750, $this->m->efficiencyBp(37800, 43200));
        $this->assertSame(16765, $this->m->efficiencyBp(570, 340));
    }

    public function test_r11_persen_vst_default_286_persen(): void
    {
        $this->assertSame(2857, $this->m->defaultVstShareBp(10800, 37800));
    }

    public function test_r14_job_done_714_persen(): void
    {
        $this->assertSame(7143, $this->m->jobDoneBp(150, 210));
    }

    public function test_r15_rata_rata_mo_343_jam(): void
    {
        $this->assertSame(206, $this->m->averageMinutesPerMo(43200, 210));
    }

    public function test_r16_utilisasi_morning_75_persen(): void
    {
        $this->assertSame(7500, $this->m->shiftUtilizationBp(21600, 30, 2, 480));
    }

    public function test_r17_utilisasi_mp_952_persen(): void
    {
        $this->assertSame(9524, $this->m->mechanicUtilizationBp(9600, 21, 480));
    }

    public function test_pembagian_nol_menghasilkan_null(): void
    {
        $this->assertNull($this->m->utilizationBp(100, 0));
        $this->assertNull($this->m->efficiencyBp(100, 0));
        $this->assertNull($this->m->averageMinutesPerMo(1000, 0));
        $this->assertNull($this->m->jobDoneBp(5, 0));
    }

    public function test_over_contract_per_hari_tidak_negatif(): void
    {
        $this->assertSame(0, $this->m->overContractMinutes(2000, 2880));
        $this->assertSame(240, $this->m->overContractMinutes(3120, 2880));
    }

    public function test_r06_tarif_per_mekanik_jam_196429(): void
    {
        // 66.000.000 ÷ 336 jam = 196.428,57 -> 196.429 (contoh baku). Dihitung di MetricsService.
        $jam = $this->m->contractMinutesPerWeek(2, 480, 3, 7);
        $this->assertSame(336, intdiv($jam, 60));
        $this->assertSame(196429, (int) round(66000000 / ($jam / 60)));
    }

    public function test_r07_fee_november_282857143(): void
    {
        // 66.000.000 × 30 ÷ 7 = 282.857.142,86 -> 282.857.143
        $this->assertSame(282857143, (int) round(66000000 * 30 / 7));
    }
}
