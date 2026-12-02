<?php

namespace Tests\Feature\Synthetic;

use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class GenerateDailyReportCommandTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->folder = storage_path('app/testing/cmd-'.uniqid());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    public function test_command_membuat_file_xlsx_dan_menampilkan_kasus_kotor(): void
    {
        $this->artisan('app:generate-daily-report', [
            'year' => 2026,
            'month' => 11,
            '--seed' => 1,
            '--dirty' => true,
            '--out' => $this->folder,
        ])
            ->expectsOutputToContain('Kasus kotor:')
            ->expectsOutputToContain('kasus 9')
            ->assertExitCode(0);

        $this->assertFileExists($this->folder.'/daily-report-2026-11.xlsx');
    }

    public function test_bulan_di_luar_rentang_ditolak(): void
    {
        $this->artisan('app:generate-daily-report', [
            'year' => 2026,
            'month' => 13,
            '--out' => $this->folder,
        ])->assertExitCode(1);
    }

    public function test_fixture_golden_sesuai_expected_json(): void
    {
        $path = base_path('tests/Fixtures/golden-2026-11.xlsx');
        $expected = json_decode(file_get_contents(base_path('tests/Fixtures/golden-2026-11.expected.json')), true, 512, JSON_THROW_ON_ERROR);

        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);

        foreach ($expected['sheets'] as $name => $harapan) {
            $sheet = $spreadsheet->getSheetByName($name);
            $this->assertNotNull($sheet, "Sheet {$name} tidak ada.");

            $dataRows = 0;
            $mo = [];
            $shift = ['S1' => 0, 'S2' => 0, 'S3' => 0];
            for ($row = $harapan['header_row'] + 1; $row <= $sheet->getHighestRow(); $row++) {
                $no = $sheet->getCell("A{$row}")->getValue();
                $desc = $sheet->getCell("H{$row}")->getValue();
                if ($no === null && $desc === null) {
                    continue;
                }
                $dataRows++;
                $s = $sheet->getCell("C{$row}")->getValue();
                if (isset($shift[$s])) {
                    $shift[$s]++;
                }
                $m = $sheet->getCell("F{$row}")->getValue();
                if ($m !== null && ! in_array(trim((string) $m), ['-', '--'], true)) {
                    $mo[(string) $m] = true;
                }
            }

            $this->assertSame($harapan['baris_data'], $dataRows, "baris_data sheet {$name}");
            // Di level generator, MO bernilai distinct sudah sama dengan expected.json.
            // per_shift setelah carry-forward dan tanpa_mo diuji di FEAT-03 (GoldenSheetTest).
            $this->assertSame($harapan['mo_unik'], count($mo), "mo_unik sheet {$name}");
        }
    }
}
