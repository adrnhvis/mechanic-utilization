<?php

namespace Tests\Unit\Import;

use App\Services\Import\HeaderLocator;
use Tests\TestCase;

class HeaderLocatorTest extends TestCase
{
    /**
     * @param  array<int, list<string>>  $barisHeader  nomor baris => daftar teks kolom
     * @return array<int, array<int, string|null>>
     */
    private function grid(array $barisHeader): array
    {
        $grid = [];
        foreach ($barisHeader as $row => $cols) {
            $grid[$row] = [];
            foreach ($cols as $i => $teks) {
                $grid[$row][$i + 1] = $teks;
            }
        }

        return $grid;
    }

    private function headerInti(): array
    {
        return ['No.', 'Date', 'Shift', 'Mechanic', 'Unit Number', 'MO Number', 'Function Group', 'Description', 'Job Category', 'VST', 'Start', 'Finish', 'Mech. Avl. (hrs)', 'Remarks'];
    }

    public function test_header_di_baris_5_ditemukan(): void
    {
        $hasil = (new HeaderLocator)->locate($this->grid([5 => $this->headerInti()]));

        $this->assertSame(5, $hasil['header_row']);
        $this->assertSame(6, $hasil['data_start']);
        $this->assertSame(2, $hasil['columns']['date']);
        $this->assertSame(6, $hasil['columns']['mo_number']);
    }

    public function test_header_di_baris_7_ditemukan(): void
    {
        $hasil = (new HeaderLocator)->locate($this->grid([7 => $this->headerInti()]));

        $this->assertSame(7, $hasil['header_row']);
        $this->assertSame(8, $hasil['data_start']);
    }

    public function test_header_dua_baris_mech_avl_digabung(): void
    {
        $baris5 = $this->headerInti();
        $baris5[12] = 'Mech. Avl.';
        $baris6 = array_fill(0, 14, null);
        $baris6[12] = '(hrs)';

        $hasil = (new HeaderLocator)->locate($this->grid([5 => $baris5, 6 => $baris6]));

        $this->assertSame(5, $hasil['header_row']);
        $this->assertArrayHasKey('mech_avl', $hasil['columns']);
    }

    public function test_sheet_tanpa_finish_dilewati_dengan_daftar_hilang(): void
    {
        $tanpaFinish = array_values(array_filter($this->headerInti(), fn ($h) => $h !== 'Finish'));

        $hasil = (new HeaderLocator)->locate($this->grid([5 => $tanpaFinish]));

        $this->assertArrayHasKey('missing', $hasil);
        $this->assertSame(['finish'], $hasil['missing']);
    }

    public function test_normalisasi_teks_header(): void
    {
        $locator = new HeaderLocator;

        $this->assertSame('mech_avl', $locator->canonical('Mech. Avl. (hrs)'));
        $this->assertSame('mech_avl', $locator->canonical('Mech. Avl.'));
        $this->assertSame('mo_number', $locator->canonical('  MO   Number '));
        $this->assertSame('description', $locator->canonical('DESCRIPTION'));
        $this->assertNull($locator->canonical('Catatan lain'));
    }
}
