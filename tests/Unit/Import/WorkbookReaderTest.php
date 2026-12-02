<?php

namespace Tests\Unit\Import;

use App\Services\Import\WorkbookReader;
use Tests\TestCase;

class WorkbookReaderTest extends TestCase
{
    private function fixture(): string
    {
        return base_path('tests/Fixtures/golden-2026-11.xlsx');
    }

    public function test_hanya_sheet_tanggal_dan_mekanik_yang_dibaca(): void
    {
        $hasil = (new WorkbookReader)->read($this->fixture());

        $this->assertSame(['Mekanik', '01', '02', '03'], array_slice(array_keys($hasil), 0, 4));
        $this->assertCount(32, $hasil, '30 sheet tanggal + sheet 31 tambahan (kasus 17) + Mekanik.');
    }

    public function test_pengenal_sheet(): void
    {
        $this->assertTrue(WorkbookReader::isDateSheet('01'));
        $this->assertTrue(WorkbookReader::isDateSheet(' 7 '));
        $this->assertFalse(WorkbookReader::isDateSheet('Ringkasan'));
        $this->assertTrue(WorkbookReader::isMechanicSheet(' mekanik '));
    }

    public function test_sel_di_luar_kolom_n_tidak_dimuat(): void
    {
        $hasil = (new WorkbookReader)->read($this->fixture());

        foreach ($hasil['01'] as $row) {
            foreach (array_keys($row) as $col) {
                $this->assertLessThanOrEqual(14, $col, 'Kolom lebih dari N (14) tidak boleh dimuat.');
            }
        }
    }

    public function test_file_bukan_xlsx_ditolak(): void
    {
        $path = storage_path('app/testing/bukan.xlsx');
        @mkdir(dirname($path), 0775, true);
        file_put_contents($path, 'ini bukan excel');

        $this->expectException(\Throwable::class);
        (new WorkbookReader)->read($path);
    }
}
