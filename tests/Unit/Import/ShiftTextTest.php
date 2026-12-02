<?php

namespace Tests\Unit\Import;

use App\Enums\Shift;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ShiftTextTest extends TestCase
{
    public static function shiftProvider(): array
    {
        return [
            'morning' => ['morning', Shift::Morning],
            'Pagi' => ['Pagi', Shift::Morning],
            'S1' => ['S1', Shift::Morning],
            '1' => ['1', Shift::Morning],
            'Sore' => ['Sore', Shift::Evening],
            'S2' => ['s2', Shift::Evening],
            'malam' => ['malam', Shift::Overnight],
            '3' => ['3', Shift::Overnight],
            'Siang tidak dikenal' => ['Siang', null],
            'kosong' => ['', null],
        ];
    }

    #[DataProvider('shiftProvider')]
    public function test_teks_shift_dipetakan(string $teks, ?Shift $harapan): void
    {
        $this->assertSame($harapan, Shift::fromText($teks));
    }

    public function test_kode_dan_urutan_shift(): void
    {
        $this->assertSame('S1', Shift::Morning->code());
        $this->assertSame('S3', Shift::Overnight->code());
        $this->assertSame(2, Shift::Evening->order());
    }
}
