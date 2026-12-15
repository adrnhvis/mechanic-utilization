<?php

namespace App\Enums;

enum ImportSource: string
{
    case Excel = 'excel';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Excel => 'Excel',
            self::Manual => 'Input Manual',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Excel => 'info',
            self::Manual => 'success',
        };
    }
}
