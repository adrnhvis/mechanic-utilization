<?php

namespace Tests\Unit\Import;

use App\Services\Import\ValueParser;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ValueParserTest extends TestCase
{
    public static function waktuProvider(): array
    {
        return [
            'TP-01 pecahan 07:00' => [0.29166666, 420],
            'TP-02 serial + 08:00' => [46296.3333, 480],
            'TP-03 teks 07:30' => ['07:30', 450],
            'TP-04 teks 07.30' => ['07.30', 450],
            'TP-05 teks 0730' => ['0730', 450],
            'TP-06 teks 7:30 PM' => ['7:30 PM', 1170],
            'TP-07 teks 12:00 AM' => ['12:00 AM', 0],
            'TP-08 teks 24:00' => ['24:00', 1440],
            'TP-10 teks 25:00 tidak valid' => ['25:00', null],
            'TP-11 teks abc tidak valid' => ['abc', null],
            'TP-12 pecahan 0.999999 dibulatkan 24:00' => [0.999999, 1440],
            'TP-01 teks pecahan 0.29166666 (sel Excel sebagai string)' => ['0.29166666', 420],
            'teks pecahan 0.3125 = 07:30' => ['0.3125', 450],
            'finish overnight teks 1.0840277778 = 02:01' => ['1.0840277778', 121],
            'finish overnight float 1.0840277778 = 02:01' => [1.0840277778, 121],
            'kosong' => [null, null],
            'string kosong' => ['', null],
        ];
    }

    #[DataProvider('waktuProvider')]
    public function test_parse_waktu(mixed $input, ?int $expected): void
    {
        $this->assertSame($expected, (new ValueParser)->parseTimeToMinutes($input));
    }

    public function test_tp09_datetime_1545_menjadi_945_menit(): void
    {
        $dt = new DateTimeImmutable('2026-11-05 15:45:00');

        $this->assertSame(945, (new ValueParser)->parseTimeToMinutes($dt));
    }

    public static function angkaProvider(): array
    {
        return [
            'koma desimal' => ['2,5', 2.5],
            'titik desimal' => ['2.5', 2.5],
            'ribuan dan desimal Indonesia' => ['1.234,5', 1234.5],
            'nol' => ['0', null],
            'strip' => ['-', null],
            'negatif' => ['-1', null],
            'kosong' => ['', null],
            'non angka' => ['abc', null],
        ];
    }

    #[DataProvider('angkaProvider')]
    public function test_parse_angka(string $input, ?float $expected): void
    {
        $this->assertSame($expected, (new ValueParser)->parseNumber($input));
    }

    public function test_vst_2_koma_5_jam_menjadi_150_menit(): void
    {
        $this->assertSame(150, (new ValueParser)->parseVstToMinutes('2,5'));
    }

    public function test_angka_1234_koma_5_jam_menjadi_74070_menit(): void
    {
        $this->assertSame(74070, (new ValueParser)->parseVstToMinutes('1.234,5'));
    }
}
