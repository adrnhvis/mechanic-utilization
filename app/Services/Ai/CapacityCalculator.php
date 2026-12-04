<?php

namespace App\Services\Ai;

/**
 * Kebutuhan mekanik dari kebutuhan menit (R-21..R-25, FEAT-09 bagian e). Murni integer, tanpa DB.
 */
final class CapacityCalculator
{
    /**
     * @param  array{mechanics_per_shift: int, minutes_per_shift: int, shifts_per_day: int, target_utilization_bp: int}  $settings
     * @return array{capacity_minutes_per_mechanic_day: int, mechanics_per_day_needed: int, mechanics_per_shift_needed: int, contract_mechanics_per_shift: int, gap_vs_contract: int}
     */
    public function calculate(int $needMinutes, array $settings): array
    {
        $shift = (int) $settings['shifts_per_day'];
        $menitShift = (int) $settings['minutes_per_shift'];
        $targetBp = (int) $settings['target_utilization_bp'];

        if ($shift <= 0 || $menitShift <= 0 || $targetBp <= 0) {
            throw new \InvalidArgumentException('Parameter kapasitas harus lebih besar dari nol.');
        }

        // Kapasitas satu mekanik per hari pada target utilisasi: H × S × U*. Dibulatkan ke bawah, sama dengan 1.152 menit untuk default.
        $kapasitasMenit = intdiv($menitShift * $shift * $targetBp, 10000);

        $mekanikPerHari = $needMinutes <= 0 ? 0 : (int) ceil($needMinutes / $kapasitasMenit);
        $mekanikPerShift = $mekanikPerHari === 0 ? 0 : (int) ceil($mekanikPerHari / $shift);
        $kontrak = (int) $settings['mechanics_per_shift'];

        return [
            'capacity_minutes_per_mechanic_day' => $kapasitasMenit,
            'mechanics_per_day_needed' => $mekanikPerHari,
            'mechanics_per_shift_needed' => $mekanikPerShift,
            'contract_mechanics_per_shift' => $kontrak,
            'gap_vs_contract' => $mekanikPerShift - $kontrak,
        ];
    }
}
