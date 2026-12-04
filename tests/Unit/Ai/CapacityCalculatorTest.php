<?php

namespace Tests\Unit\Ai;

use App\Services\Ai\CapacityCalculator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CapacityCalculatorTest extends TestCase
{
    /** @return array{mechanics_per_shift: int, minutes_per_shift: int, shifts_per_day: int, target_utilization_bp: int} */
    private function pengaturan(): array
    {
        return ['mechanics_per_shift' => 2, 'minutes_per_shift' => 480, 'shifts_per_day' => 3, 'target_utilization_bp' => 8000];
    }

    #[Test]
    public function ac_09_3_kebutuhan_3600_menit_menghasilkan_4_per_hari_2_per_shift_dan_gap_nol(): void
    {
        $hasil = (new CapacityCalculator)->calculate(3600, $this->pengaturan());

        $this->assertSame(1152, $hasil['capacity_minutes_per_mechanic_day']);
        $this->assertSame(4, $hasil['mechanics_per_day_needed']);
        $this->assertSame(2, $hasil['mechanics_per_shift_needed']);
        $this->assertSame(0, $hasil['gap_vs_contract']);
    }

    #[Test]
    public function ac_09_4_kebutuhan_2000_menit_menghasilkan_gap_negatif_satu(): void
    {
        $hasil = (new CapacityCalculator)->calculate(2000, $this->pengaturan());

        $this->assertSame(2, $hasil['mechanics_per_day_needed']);
        $this->assertSame(1, $hasil['mechanics_per_shift_needed']);
        $this->assertSame(-1, $hasil['gap_vs_contract']);
    }

    #[Test]
    public function kebutuhan_nol_menghasilkan_nol_mekanik(): void
    {
        $hasil = (new CapacityCalculator)->calculate(0, $this->pengaturan());

        $this->assertSame(0, $hasil['mechanics_per_day_needed']);
        $this->assertSame(0, $hasil['mechanics_per_shift_needed']);
    }

    #[Test]
    public function parameter_kapasitas_nol_ditolak(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new CapacityCalculator)->calculate(100, ['mechanics_per_shift' => 2, 'minutes_per_shift' => 480, 'shifts_per_day' => 0, 'target_utilization_bp' => 8000]);
    }
}
