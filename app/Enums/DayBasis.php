<?php

namespace App\Enums;

enum DayBasis: string
{
    case Covered = 'covered';
    case Calendar = 'calendar';

    public function label(): string
    {
        return match ($this) {
            self::Covered => 'Covered (hanya hari yang tercakup data)',
            self::Calendar => 'Calendar (semua hari kalender)',
        };
    }
}
