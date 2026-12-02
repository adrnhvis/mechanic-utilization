<?php

namespace Tests\Unit\Synthetic;

use App\Services\Synthetic\DailyReportGenerator;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class DailyReportGeneratorTest extends TestCase
{
    private function buatFile(int $seed, bool $dirty): string
    {
        $path = storage_path('app/testing/gen-'.$seed.'-'.($dirty ? 'dirty' : 'clean').'-'.uniqid().'.xlsx');
        @mkdir(dirname($path), 0775, true);

        app(DailyReportGenerator::class)->generate(2026, 11, $seed, $dirty, $path);

        return $path;
    }

    /**
     * @return array<string, string>
     */
    private function bacaSel(string $path): array
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);

        $cells = [];
        foreach ($spreadsheet->getAllSheets() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                foreach ($row->getCellIterator() as $cell) {
                    $value = $cell->getValue();
                    if ($value !== null) {
                        $cells[$sheet->getTitle().'!'.$cell->getCoordinate()] = (string) $value;
                    }
                }
            }
        }

        return $cells;
    }

    public function test_seed_sama_menghasilkan_isi_sel_identik(): void
    {
        $a = $this->buatFile(7, false);
        $b = $this->buatFile(7, false);

        $this->assertSame($this->bacaSel($a), $this->bacaSel($b));
    }

    public function test_seed_berbeda_menghasilkan_isi_berbeda(): void
    {
        $a = $this->bacaSel($this->buatFile(7, false));
        $b = $this->bacaSel($this->buatFile(8, false));

        $this->assertNotSame($a, $b);
    }

    public function test_file_bersih_berisi_sheet_01_sampai_30_dan_mekanik(): void
    {
        $path = $this->buatFile(42, false);
        $names = IOFactory::createReaderForFile($path)->listWorksheetNames($path);

        $expected = ['Mekanik'];
        for ($d = 1; $d <= 30; $d++) {
            $expected[] = str_pad((string) $d, 2, '0', STR_PAD_LEFT);
        }

        $this->assertSame($expected, $names);
    }

    public function test_sheet_mekanik_berisi_enam_mekanik(): void
    {
        $sel = $this->bacaSel($this->buatFile(42, false));

        $this->assertSame('MP', $sel['Mekanik!A2']);
        $this->assertSame('Mulani P Manullang', $sel['Mekanik!B2']);
        $this->assertSame('RS', $sel['Mekanik!A7']);
    }

    public function test_kasus_kotor_menghasilkan_daftar_lokasi(): void
    {
        $result = app(DailyReportGenerator::class)->generate(
            2026, 11, 1, true, storage_path('app/testing/dirty-'.uniqid().'.xlsx')
        );

        // Setiap kasus wajib (2–11, 13–17) tercatat minimal sekali; kasus 1 bisa beberapa kali.
        $kasus = [];
        foreach ($result['dirty_cases'] as $teks) {
            preg_match('/\(kasus (\d+)\)/', $teks, $m);
            if (isset($m[1])) {
                $kasus[(int) $m[1]] = true;
            }
        }
        foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 13, 14, 15, 16, 17] as $wajib) {
            $this->assertArrayHasKey($wajib, $kasus, "Kasus {$wajib} tidak tercatat.");
        }
        $this->assertContains('Sheet 20: tanpa data, data tidak lengkap (kasus 14)', $result['dirty_cases']);
    }

    public function test_header_kotor_di_baris_7_untuk_kelipatan_empat(): void
    {
        $sel = $this->bacaSel($this->buatFile(1, true));

        $this->assertSame('Date', $sel['04!B7']);
        $this->assertSame('Date', $sel['05!B5']);
    }
}
