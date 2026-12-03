<?php

namespace App\Services\Import;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Mengubah nilai sel Excel menjadi menit (waktu) atau jam (VST) dalam bentuk integer.
 * Tanpa DB. Lihat FEAT-03 bagian (e) dan PRD §7.4.
 */
final class ValueParser
{
    /**
     * Waktu dalam menit sejak 00:00. Nilai 1440 = 24:00 (tengah malam hari berikutnya).
     *
     * @return int|null null jika tidak bisa diparse
     */
    public function parseTimeToMinutes(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        // Sel Excel "0" pada kolom waktu berarti 00:00 (WorkbookReader menyimpan sel sebagai string).
        if (is_string($value) && trim($value) === '0') {
            return 0;
        }

        if ($value instanceof DateTimeInterface) {
            return ((int) $value->format('H')) * 60 + (int) $value->format('i');
        }

        if (is_int($value) || is_float($value)) {
            return $this->serialFractionToMinutes((float) $value);
        }

        // WorkbookReader menyimpan sel sebagai teks. Pecahan hari Excel ("0.3125") harus dibaca sebagai angka.
        // Pecahan Excel hanya untuk nilai < 1 ("0.3125") atau serial tanggal besar ("46296.3333").
        // "07.30" tetap jam, karena bagian bulatnya 07 (bukan 0 dan bukan serial).
        // Pecahan Excel: "0.625" (bagian bulat 0) atau "1.0840277778" (desimal >= 4 digit).
        // "07.30" tetap jam: bagian bulat 07 dan hanya 2 digit desimal.
        if (is_string($value) && preg_match('/^0\.\d+$/', trim($value)) === 1) {
            return $this->serialFractionToMinutes((float) trim($value));
        }
        if (is_string($value) && preg_match('/^\d+\.\d{4,}$/', trim($value)) === 1) {
            return $this->serialFractionToMinutes((float) trim($value));
        }

        return $this->parseTimeText((string) $value);
    }

    /**
     * Pecahan hari Excel (serial tanggal + waktu, atau pecahan murni) ke menit.
     */
    private function serialFractionToMinutes(float $serial): ?int
    {
        if ($serial < 0) {
            return null;
        }

        $fraction = $serial >= 1 ? $serial - floor($serial) : $serial;
        $minutes = (int) round($fraction * 1440);

        // Pecahan mendekati 1 (mis. 0.999999) dibulatkan ke 1440 = 24:00, sesuai TP-12.
        return $minutes > 1440 ? null : $minutes;
    }

    private function parseTimeText(string $text): ?int
    {
        $text = strtoupper(trim($text));

        if (preg_match('/^(\d{1,2})[:.](\d{2})\s*(AM|PM)?$/', $text, $m) === 1) {
            $hour = (int) $m[1];
            $minute = (int) $m[2];
            $meridiem = $m[3] ?? null;
        } elseif (preg_match('/^(\d{2})(\d{2})$/', $text, $m) === 1) {
            $hour = (int) $m[1];
            $minute = (int) $m[2];
            $meridiem = null;
        } else {
            return null;
        }

        if ($meridiem !== null) {
            if ($hour < 1 || $hour > 12) {
                return null;
            }
            $hour = ($hour % 12) + ($meridiem === 'PM' ? 12 : 0);
        }

        if ($hour === 24 && $minute === 0) {
            return 1440;
        }

        if ($hour > 23 || $minute > 59) {
            return null;
        }

        return $hour * 60 + $minute;
    }

    /**
     * Angka format Indonesia ("2,5" dan "1.234,5") ke float. Null untuk kosong, "-", "0", negatif, atau non-angka.
     */
    public function parseNumber(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return $value > 0 ? (float) $value : null;
        }

        $text = trim((string) $value);
        if ($text === '' || $text === '-' || $text === '0') {
            return null;
        }

        if (str_contains($text, ',') && str_contains($text, '.')) {
            // Pemisah yang muncul paling akhir adalah desimal; yang lain adalah ribuan.
            $decimal = strrpos($text, ',') > strrpos($text, '.') ? ',' : '.';
            $thousands = $decimal === ',' ? '.' : ',';
            $text = str_replace($thousands, '', $text);
            $text = str_replace($decimal, '.', $text);
        } elseif (str_contains($text, ',')) {
            $text = str_replace(',', '.', $text);
        }

        if (preg_match('/^\d+(\.\d+)?$/', $text) !== 1) {
            return null;
        }

        $number = (float) $text;

        return $number > 0 ? $number : null;
    }

    /**
     * VST (jam) ke menit integer, dibulatkan ke menit terdekat. Null jika tidak valid.
     */
    public function parseVstToMinutes(mixed $value): ?int
    {
        $hours = $this->parseNumber($value);

        return $hours === null ? null : (int) round($hours * 60);
    }

    /**
     * Tanggal hanya untuk pemakaian internal; mengembalikan null jika tidak bisa diparse.
     */
    public function parseDate(mixed $value): ?CarbonImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value)->startOfDay();
        }

        if (is_int($value) || is_float($value)) {
            return CarbonImmutable::create(1899, 12, 30)->addDays((int) floor((float) $value));
        }

        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d'] as $format) {
            $parsed = CarbonImmutable::createFromFormat($format, trim((string) $value));
            if ($parsed !== false) {
                return $parsed->startOfDay();
            }
        }

        return null;
    }
}
