<?php

namespace Tests\Unit\Import;

use App\Services\Import\RowResolver;
use Tests\TestCase;

class RowResolverTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function baris(array $isi = []): array
    {
        return array_merge([
            'date' => null, 'shift' => null, 'mechanic' => null, 'unit_number' => null,
            'mo_number' => null, 'description' => null, 'start' => null, 'finish' => null,
            'vst' => null, 'remarks' => null, 'function_group' => null, 'job_category' => null,
        ], $isi);
    }

    public function test_carry_forward_mengisi_date_shift_mekanik_unit_dan_mo(): void
    {
        $r = new RowResolver;

        $r->resolve($this->baris(['date' => '2026-11-05', 'shift' => 'morning', 'mechanic' => 'MP', 'unit_number' => 'RTP0168', 'mo_number' => '201961600001', 'description' => 'Check brake', 'start' => 420, 'finish' => 540]));
        $hasil = $r->resolve($this->baris(['description' => 'Replace pad', 'start' => 540, 'finish' => 690]));

        $this->assertSame(['date', 'shift', 'mechanic', 'unit_number', 'mo_number'], $hasil['carried_fields']);
        $this->assertSame('MP', $hasil['row']['mechanic']);
        $this->assertSame('201961600001', $hasil['row']['mo_number']);
        $this->assertSame('morning', $hasil['row']['shift']);
    }

    public function test_baris_kosong_mereset_konteks_blok_tapi_tidak_konteks_shift(): void
    {
        $r = new RowResolver;

        $r->resolve($this->baris(['date' => '2026-11-05', 'shift' => 'morning', 'mechanic' => 'MP', 'mo_number' => '201961600001', 'description' => 'Check brake', 'start' => 420, 'finish' => 540]));
        $this->assertNull($r->resolve($this->baris()));

        $hasil = $r->resolve($this->baris(['mo_number' => '201961600002', 'description' => 'Service A', 'start' => 720, 'finish' => 900]));

        $this->assertNull($hasil['row']['mechanic'], 'Mekanik tidak boleh bocor lewat baris kosong.');
        $this->assertSame('2026-11-05', $hasil['row']['date'], 'Tanggal harus tetap terbawa lewat baris kosong.');
        $this->assertSame('morning', $hasil['row']['shift'], 'Shift harus tetap terbawa lewat baris kosong.');
    }

    public function test_mekanik_berubah_memulai_blok_baru_dan_mereset_unit(): void
    {
        $r = new RowResolver;

        $r->resolve($this->baris(['date' => '2026-11-05', 'shift' => 'morning', 'mechanic' => 'MP', 'unit_number' => 'RTP0168', 'mo_number' => '201961600001', 'description' => 'A', 'start' => 420, 'finish' => 480]));
        $hasil = $r->resolve($this->baris(['mechanic' => 'AR', 'description' => 'B', 'start' => 480, 'finish' => 540]));

        $this->assertSame('AR', $hasil['row']['mechanic']);
        $this->assertNull($hasil['row']['unit_number'], 'Unit tidak diwarisi lintas blok.');
        $this->assertNull($hasil['row']['mo_number'], 'MO tidak diwarisi saat mekanik baru tanpa MO.');
    }

    public function test_mo_tanda_strip_dinormalisasi_menjadi_null(): void
    {
        $r = new RowResolver;

        $hasil = $r->resolve($this->baris(['date' => '2026-11-05', 'shift' => 'morning', 'mechanic' => 'MP', 'mo_number' => '-', 'description' => 'Jam tanpa MO', 'start' => 420, 'finish' => 480]));

        $this->assertNull($hasil['row']['mo_number']);
    }

    public function test_vst_tidak_ikut_carry_forward(): void
    {
        $r = new RowResolver;

        $r->resolve($this->baris(['date' => '2026-11-05', 'shift' => 'morning', 'mechanic' => 'MP', 'mo_number' => '201961600001', 'vst' => '3', 'description' => 'A', 'start' => 420, 'finish' => 480]));
        $hasil = $r->resolve($this->baris(['description' => 'B', 'start' => 480, 'finish' => 540]));

        $this->assertNull($hasil['row']['vst'], 'VST baris pertama tidak boleh terbawa ke baris kedua.');
        $this->assertNotContains('vst', $hasil['carried_fields']);
    }

    public function test_baris_konteks_saja_tidak_menghasilkan_log(): void
    {
        $r = new RowResolver;

        $hasil = $r->resolve($this->baris(['mo_number' => '201961600009', 'mechanic' => 'MP']));

        $this->assertNull($hasil);
    }

    public function test_berhenti_setelah_50_baris_kosong_berturut_turut(): void
    {
        $r = new RowResolver;

        for ($i = 0; $i < 49; $i++) {
            $r->resolve($this->baris());
        }
        $this->assertFalse($r->shouldStop());

        $r->resolve($this->baris());
        $this->assertTrue($r->shouldStop());
    }
}
