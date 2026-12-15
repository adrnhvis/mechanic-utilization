<?php

namespace App\Enums;

enum UserRole: string
{
    case Manager = 'manager';
    case Employee = 'employee';

    public function label(): string
    {
        return match ($this) {
            self::Manager => 'Manajer (SOH)',
            self::Employee => 'Karyawan',
        };
    }
}
