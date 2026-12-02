<?php

namespace App\Enums;

enum DayPattern: string
{
    case Light = 'ringan';
    case Normal = 'normal';
    case Peak = 'puncak';

    /**
     * Rentang jumlah MO per hari (PRD FEAT-02 bagian c).
     *
     * @return array{min: int, max: int}
     */
    public function moRange(): array
    {
        return match ($this) {
            self::Light => ['min' => 4, 'max' => 6],
            self::Normal => ['min' => 8, 'max' => 10],
            self::Peak => ['min' => 13, 'max' => 16],
        };
    }

    /**
     * Rentang total VST per hari dalam jam (PRD FEAT-02 bagian c).
     *
     * @return array{min: int, max: int}
     */
    public function vstHoursRange(): array
    {
        return match ($this) {
            self::Light => ['min' => 15, 'max' => 20],
            self::Normal => ['min' => 32, 'max' => 38],
            self::Peak => ['min' => 46, 'max' => 54],
        };
    }

    /**
     * Peluang blok selesai (completed/ok), sisanya pending.
     */
    public function doneProbabilityPercent(): int
    {
        return match ($this) {
            self::Light => 85,
            self::Normal => 65,
            self::Peak => 40,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Light => 'Ringan',
            self::Normal => 'Normal',
            self::Peak => 'Puncak',
        };
    }
}
