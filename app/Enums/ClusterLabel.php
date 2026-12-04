<?php

namespace App\Enums;

enum ClusterLabel: string
{
    case SangatRingan = 'sangat_ringan';
    case Ringan = 'ringan';
    case Normal = 'normal';
    case Tinggi = 'tinggi';
    case Puncak = 'puncak';

    public function label(): string
    {
        return match ($this) {
            self::SangatRingan => 'Sangat Ringan',
            self::Ringan => 'Ringan',
            self::Normal => 'Normal',
            self::Tinggi => 'Tinggi',
            self::Puncak => 'Puncak',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::SangatRingan => 'gray',
            self::Ringan => 'success',
            self::Normal => 'info',
            self::Tinggi => 'warning',
            self::Puncak => 'danger',
        };
    }

    /**
     * Label berdasarkan jumlah cluster k (PRD §9.7). Urut dari beban terendah.
     *
     * @return list<self>
     */
    public static function forK(int $k): array
    {
        return match ($k) {
            2 => [self::Ringan, self::Puncak],
            3 => [self::Ringan, self::Normal, self::Puncak],
            4 => [self::Ringan, self::Normal, self::Tinggi, self::Puncak],
            5 => [self::SangatRingan, self::Ringan, self::Normal, self::Tinggi, self::Puncak],
            default => throw new \InvalidArgumentException("k={$k} di luar 2–5"),
        };
    }
}
