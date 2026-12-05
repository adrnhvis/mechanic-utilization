<?php

namespace App\Http\Resources\V1;

use BackedEnum;

/**
 * Enum dikirim sebagai {value, label} agar mobile tidak perlu menyalin terjemahan.
 */
final class EnumValue
{
    /** @return array{value: string, label: string}|null */
    public static function of(?BackedEnum $enum): ?array
    {
        if ($enum === null) {
            return null;
        }

        return [
            'value' => (string) $enum->value,
            'label' => method_exists($enum, 'label') ? $enum->label() : (string) $enum->value,
        ];
    }
}
