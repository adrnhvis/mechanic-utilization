<?php

namespace App\Services\Metrics;

use App\Support\Format;

/**
 * Rumus inti dashboard (PRD §9.3, FEAT-08 bagian e). Murni: menerima angka, mengembalikan angka.
 * Semua pembagian dengan nol menghasilkan null (tampil "-"). Persen dalam basis point.
 */
final class MetricsCalculator
{
    /** R-01: Billed = D × M × Hm × S (menit). */
    public function billedMinutes(int $days, int $mechanicsPerShift, int $minutesPerShift, int $shiftsPerDay): int
    {
        return $days * $mechanicsPerShift * $minutesPerShift * $shiftsPerDay;
    }

    /** R-05: jam kontrak per minggu = M × H × S × W (menit). */
    public function contractMinutesPerWeek(int $mechanicsPerShift, int $minutesPerShift, int $shiftsPerDay, int $daysPerWeek): int
    {
        return $mechanicsPerShift * $minutesPerShift * $shiftsPerDay * $daysPerWeek;
    }

    /** R-03: Utilization = Recorded ÷ Billed, dalam basis point. Boleh lebih dari 10000. */
    public function utilizationBp(int $recordedMinutes, int $billedMinutes): ?int
    {
        return Format::ratioBasisPoints($recordedMinutes, $billedMinutes);
    }

    /** R-04: idle = Billed − Recorded; negatif berarti Over Contract (tidak di-clamp). */
    public function idleMinutes(int $billedMinutes, int $recordedMinutes): int
    {
        return $billedMinutes - $recordedMinutes;
    }

    /** Over Contract per hari: max(0, Recorded − Billed). Dijumlahkan di luar fungsi ini. */
    public function overContractMinutes(int $recordedMinutes, int $billedMinutes): int
    {
        return max(0, $recordedMinutes - $billedMinutes);
    }

    /** R-10: Efficiency = Σ VST efektif ÷ Σ jam aktual, basis point. Tidak dibatasi 100%. */
    public function efficiencyBp(int $vstEffectiveMinutesSum, int $actualMinutesSum): ?int
    {
        return Format::ratioBasisPoints($vstEffectiveMinutesSum, $actualMinutesSum);
    }

    /** R-11: % VST dari Default = Σ VST (sumber Default) ÷ Σ VST efektif, basis point. */
    public function defaultVstShareBp(int $defaultVstMinutesSum, int $vstEffectiveMinutesSum): ?int
    {
        return Format::ratioBasisPoints($defaultVstMinutesSum, $vstEffectiveMinutesSum);
    }

    /** R-20: Std Hours Earned dalam menit. Tampilan jam dibuat di UI dengan Format::hours(). */
    public function stdHoursEarnedMinutes(int $vstEffectiveMinutesSum): int
    {
        return $vstEffectiveMinutesSum;
    }

    /** R-12: MO aktif = jumlah distinct MO dari blok periode. */
    public function activeMoCount(array $moNumbers): int
    {
        return count(array_unique(array_filter($moNumbers, fn ($mo) => $mo !== null && $mo !== '')));
    }

    /** R-14: Job Done % = Done ÷ MO aktif, basis point. */
    public function jobDoneBp(int $doneCount, int $activeMoCount): ?int
    {
        return Format::ratioBasisPoints($doneCount, $activeMoCount);
    }

    /** R-15: rata-rata menit per MO = Σ total_minutes ÷ MO aktif. */
    public function averageMinutesPerMo(int $totalMinutes, int $activeMoCount): ?int
    {
        if ($activeMoCount === 0) {
            return null;
        }

        return (int) round($totalMinutes / $activeMoCount);
    }

    /** R-16: utilisasi per shift = Recorded shift ÷ (D × M × Hm). Null jika penyebut nol. */
    public function shiftUtilizationBp(int $recordedShiftMinutes, int $days, int $mechanicsPerShift, int $minutesPerShift): ?int
    {
        return Format::ratioBasisPoints($recordedShiftMinutes, $days * $mechanicsPerShift * $minutesPerShift);
    }

    /** R-17: utilisasi per mekanik = Recorded mekanik ÷ (shift tercatat × Hm). */
    public function mechanicUtilizationBp(int $recordedMinutes, int $shiftsWorked, int $minutesPerShift): ?int
    {
        return Format::ratioBasisPoints($recordedMinutes, $shiftsWorked * $minutesPerShift);
    }
}
