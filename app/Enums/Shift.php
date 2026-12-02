<?php

namespace App\Enums;

enum Shift: string
{
    case Morning = 'morning';
    case Evening = 'evening';
    case Overnight = 'overnight';

    /** Kode tampilan dan job_block_code (PRD §7.8). */
    public function code(): string
    {
        return match ($this) {
            self::Morning => 'S1',
            self::Evening => 'S2',
            self::Overnight => 'S3',
        };
    }

    /** Urutan kronologis untuk status MO (PRD FR-035). */
    public function order(): int
    {
        return match ($this) {
            self::Morning => 1,
            self::Evening => 2,
            self::Overnight => 3,
        };
    }

    /**
     * Pemetaan teks shift dari Excel (PRD §7.5). Null jika tidak dikenali (UNKNOWN_SHIFT).
     */
    public static function fromText(?string $text): ?self
    {
        if ($text === null) {
            return null;
        }

        return match (strtolower(trim($text))) {
            'morning', 'pagi', 'm', '1', 's1', 'shift 1' => self::Morning,
            'evening', 'sore', 'afternoon', 'e', '2', 's2', 'shift 2' => self::Evening,
            'overnight', 'night', 'malam', 'n', '3', 's3', 'shift 3' => self::Overnight,
            default => null,
        };
    }
}
