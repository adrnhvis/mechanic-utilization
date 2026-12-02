<?php

namespace Tests\Unit\Import;

use App\Services\Import\SheetParser;
use App\Services\Import\WorkbookReader;
use Carbon\CarbonImmutable;
use Tests\TestCase;

/**
 * Golden test (AC-03-1): parser harus cocok dengan expected.json untuk sheet 01–03.
 */
class GoldenSheetTest extends TestCase
{
    public function test_parser_cocok_dengan_expected_json_untuk_sheet_01_sampai_03(): void
    {
        $expected = json_decode(
            file_get_contents(base_path('tests/Fixtures/golden-2026-11.expected.json')),
            true, 512, JSON_THROW_ON_ERROR,
        );
        $sheets = (new WorkbookReader)->read(base_path('tests/Fixtures/golden-2026-11.xlsx'));
        $parser = new SheetParser;

        foreach ($expected['sheets'] as $nama => $harapan) {
            $hasil = $parser->parse($nama, $sheets[$nama], CarbonImmutable::create(2026, 11, (int) $nama));
            $logs = $hasil['logs'];

            $mo = [];
            $tanpaMo = 0;
            $perShift = ['S1' => 0, 'S2' => 0, 'S3' => 0];
            $kodeShift = ['morning' => 'S1', 'evening' => 'S2', 'overnight' => 'S3'];

            foreach ($logs as $log) {
                if ($log['mo_number'] === null || $log['mo_number'] === '-') {
                    $tanpaMo++;
                } else {
                    $mo[$log['mo_number']] = true;
                }
                if ($log['shift'] !== null) {
                    $perShift[$kodeShift[$log['shift']]]++;
                }
            }

            $this->assertSame($harapan['header_row'], $hasil['header_row'], "header sheet {$nama}");
            $this->assertSame($harapan['baris_data'], count($logs), "baris_data sheet {$nama}");
            $this->assertSame($harapan['mo_unik'], count($mo), "mo_unik sheet {$nama}");
            $this->assertSame($harapan['tanpa_mo'], $tanpaMo, "tanpa_mo sheet {$nama}");
            $this->assertSame($harapan['per_shift'], $perShift, "per_shift sheet {$nama}");
        }
    }
}
