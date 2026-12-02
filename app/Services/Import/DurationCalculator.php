<?php

namespace App\Services\Import;

/**
 * Durasi kerja dalam menit integer (PRD §7.5, FEAT-03 bagian e).
 *
 * Aturan:
 * - Shift overnight: jam < 12:00 dianggap milik hari berikutnya.
 * - Finish 00:00 pada shift non-overnight = tengah malam hari berikutnya.
 * - Finish < Start setelah aturan di atas = NEGATIVE_DURATION (durasi 0).
 * - Start = Finish = durasi 0 tanpa anomali.
 */
final class DurationCalculator
{
    public const NOON_MINUTES = 12 * 60;

    public const DAY_MINUTES = 1440;

    /**
     * @return array{minutes: int, valid: bool, anomaly: ?string}
     */
    public function calculate(?int $startMinutes, ?int $finishMinutes, ?string $shift): array
    {
        if ($startMinutes === null && $finishMinutes === null) {
            return ['minutes' => 0, 'valid' => false, 'anomaly' => null];
        }

        if ($startMinutes === null || $finishMinutes === null) {
            return ['minutes' => 0, 'valid' => false, 'anomaly' => 'MISSING_START_OR_FINISH'];
        }

        // Nilai 1440 (24:00) berarti tengah malam hari berikutnya.
        $startAbs = $startMinutes;
        $finishAbs = $finishMinutes;

        if ($shift === 'overnight') {
            if ($startAbs < self::NOON_MINUTES) {
                $startAbs += self::DAY_MINUTES;
            }
            if ($finishAbs < self::NOON_MINUTES) {
                $finishAbs += self::DAY_MINUTES;
            }
        } elseif ($finishAbs === 0 || $finishAbs === self::DAY_MINUTES) {
            $finishAbs = self::DAY_MINUTES;
        }

        if ($finishAbs < $startAbs) {
            return ['minutes' => 0, 'valid' => false, 'anomaly' => 'NEGATIVE_DURATION'];
        }

        return ['minutes' => $finishAbs - $startAbs, 'valid' => true, 'anomaly' => null];
    }
}
