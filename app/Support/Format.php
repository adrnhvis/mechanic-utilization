<?php

namespace App\Support;

/**
 * Format tampilan (PRD §10, FEAT-05 bagian f). Angka disimpan integer; format hanya di sini.
 * Null atau penyebut nol selalu menjadi "-".
 */
final class Format
{
    public const DASH = '-';

    /** Menit ke jam dengan 2 desimal, koma sebagai pemisah desimal. */
    public static function hours(?int $minutes, ?string $satuan = null): string
    {
        if ($minutes === null) {
            return self::DASH;
        }

        $angka = number_format($minutes / 60, 2, ',', '.');

        return $satuan === null ? $angka : $angka.' '.$satuan;
    }

    /** Basis point (10000 = 100%) ke persen dengan 1 desimal. */
    public static function percent(?int $basisPoints): string
    {
        if ($basisPoints === null) {
            return self::DASH;
        }

        return number_format($basisPoints / 100, 1, ',', '.').'%';
    }

    /** Rupiah tanpa desimal, titik sebagai pemisah ribuan. */
    public static function rupiah(?int $amount): string
    {
        if ($amount === null) {
            return self::DASH;
        }

        return 'Rp'.number_format($amount, 0, ',', '.');
    }

    /** Rasio dua angka menit dalam basis point; null jika penyebut nol. */
    public static function ratioBasisPoints(?int $numerator, ?int $denominator): ?int
    {
        if ($numerator === null || $denominator === null || $denominator === 0) {
            return null;
        }

        return (int) round(10000 * $numerator / $denominator);
    }
}
