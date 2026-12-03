<?php

namespace App\Enums;

/**
 * 7 kode anomali MVP (PRD §8). Kode Fase 2 sengaja tidak ada di sini.
 */
enum AnomalyCode: string
{
    case HeaderNotFound = 'HEADER_NOT_FOUND';
    case UnknownShift = 'UNKNOWN_SHIFT';
    case UnknownMechanic = 'UNKNOWN_MECHANIC';
    case MissingStartOrFinish = 'MISSING_START_OR_FINISH';
    case NegativeDuration = 'NEGATIVE_DURATION';
    case HoursWithoutMo = 'HOURS_WITHOUT_MO';
    case ExceedsMaxShiftHours = 'EXCEEDS_MAX_SHIFT_HOURS';

    public function severity(): Severity
    {
        return match ($this) {
            self::HeaderNotFound, self::UnknownShift, self::NegativeDuration => Severity::Error,
            default => Severity::Warning,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::HeaderNotFound => 'Header Tidak Ditemukan',
            self::UnknownShift => 'Shift Tidak Dikenal',
            self::UnknownMechanic => 'Mekanik Tidak Dikenal',
            self::MissingStartOrFinish => 'Start/Finish Tidak Lengkap',
            self::NegativeDuration => 'Durasi Negatif',
            self::HoursWithoutMo => 'Jam Tanpa MO',
            self::ExceedsMaxShiftHours => 'Melebihi Jam Shift',
        };
    }
}
