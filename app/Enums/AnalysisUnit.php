<?php

namespace App\Enums;

enum AnalysisUnit: string
{
    case Daily = 'daily';
    case Weekly = 'weekly';

    public function label(): string
    {
        return match ($this) {
            self::Daily => 'Harian',
            self::Weekly => 'Mingguan',
        };
    }

    /** Minimum titik data valid (PRD §9.6). */
    public function minPoints(): int
    {
        return match ($this) {
            self::Daily => 20,
            self::Weekly => 8,
        };
    }
}
