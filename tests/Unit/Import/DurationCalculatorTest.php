<?php

namespace Tests\Unit\Import;

use App\Services\Import\DurationCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DurationCalculatorTest extends TestCase
{
    public static function kasusProvider(): array
    {
        return [
            'S1 07:00-15:30 = 510' => [420, 930, 'morning', 510, true, null],
            'S2 22:00-00:00 = 120' => [1320, 0, 'evening', 120, true, null],
            'S2 23:00-24:00 = 60' => [1380, 1440, 'evening', 60, true, null],
            'S3 23:00-07:00 = 480' => [1380, 420, 'overnight', 480, true, null],
            'S3 01:00-04:30 = 210' => [60, 270, 'overnight', 210, true, null],
            'S1 15:00-07:00 negatif' => [900, 420, 'morning', 0, false, 'NEGATIVE_DURATION'],
            'S2 22:00-01:00 negatif' => [1320, 60, 'evening', 0, false, 'NEGATIVE_DURATION'],
            'start = finish = 0 tanpa anomali' => [420, 420, 'morning', 0, true, null],
            'hanya start' => [420, null, 'morning', 0, false, 'MISSING_START_OR_FINISH'],
            'hanya finish' => [null, 930, 'morning', 0, false, 'MISSING_START_OR_FINISH'],
            'keduanya kosong' => [null, null, 'morning', 0, false, null],
        ];
    }

    #[DataProvider('kasusProvider')]
    public function test_durasi(?int $start, ?int $finish, string $shift, int $minutes, bool $valid, ?string $anomaly): void
    {
        $hasil = (new DurationCalculator)->calculate($start, $finish, $shift);

        $this->assertSame($minutes, $hasil['minutes']);
        $this->assertSame($valid, $hasil['valid']);
        $this->assertSame($anomaly, $hasil['anomaly']);
    }
}
