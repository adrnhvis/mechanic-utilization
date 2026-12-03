<?php

namespace App\Enums;

enum VstSource: string
{
    case Manual = 'manual';
    case Excel = 'excel';
    case Default = 'default';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::Excel => 'Excel',
            self::Default => 'Default',
        };
    }
}
