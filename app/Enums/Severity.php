<?php

namespace App\Enums;

enum Severity: string
{
    case Error = 'error';
    case Warning = 'warning';
    case Info = 'info';

    public function label(): string
    {
        return match ($this) {
            self::Error => 'Error',
            self::Warning => 'Peringatan',
            self::Info => 'Info',
        };
    }
}
