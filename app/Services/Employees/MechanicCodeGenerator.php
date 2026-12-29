<?php

namespace App\Services\Employees;

use App\Models\Mechanic;
use Illuminate\Support\Str;

/**
 * Membuat kode mekanik dari inisial nama untuk form tambah mekanik.
 * Jika kode sudah dipakai, beri nomor urut: BS, BS2, BS3, dst.
 */
final class MechanicCodeGenerator
{
    public const MAX_LENGTH = 20;

    public function generate(string $name): string
    {
        $base = $this->initials($name);
        $code = $base;
        $sequence = 2;

        while (Mechanic::query()->where('code', $code)->exists()) {
            $suffix = (string) $sequence;
            $code = mb_substr($base, 0, self::MAX_LENGTH - strlen($suffix)).$suffix;
            $sequence++;
        }

        return $code;
    }

    private function initials(string $name): string
    {
        $words = preg_split('/\s+/', trim(Str::ascii($name)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $initials = '';

        foreach ($words as $word) {
            if (preg_match('/[A-Za-z0-9]/', $word, $matches) === 1) {
                $initials .= strtoupper($matches[0]);
            }
        }

        $initials = substr($initials, 0, self::MAX_LENGTH);

        return $initials !== '' ? $initials : 'M';
    }
}
