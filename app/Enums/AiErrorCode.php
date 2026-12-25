<?php

namespace App\Enums;

enum AiErrorCode: string
{
    case InsufficientData = 'INSUFFICIENT_DATA';
    case ZeroVariance = 'ZERO_VARIANCE';
    case Environment = 'ENVIRONMENT';
    case Timeout = 'TIMEOUT';
    case BadOutput = 'BAD_OUTPUT';
    case InvalidInput = 'INVALID_INPUT';
    case Unexpected = 'UNEXPECTED';

    /** Pesan ramah untuk SOH (PRD §9.6). */
    public function message(): string
    {
        return match ($this) {
            self::InsufficientData => 'Data tidak cukup untuk dianalisis. Perluas rentang atau impor bulan lain.',
            self::ZeroVariance => 'Sebagian fitur bernilai konstan sehingga tidak dapat dikelompokkan.',
            self::Environment => 'Mesin K-Means tidak siap. Periksa instalasi paket php-kmeans.',
            self::Timeout => 'Analisis melebihi batas waktu 120 detik.',
            self::BadOutput => 'Hasil analisis tidak dapat dibaca.',
            self::InvalidInput => 'Input analisis tidak valid.',
            self::Unexpected => 'Terjadi galat tak terduga. Detail tersimpan di riwayat run.',
        };
    }
}
