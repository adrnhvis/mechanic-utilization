<?php

namespace Tests\Unit\Blocks;

use App\Services\Blocks\VstEditor;
use Tests\TestCase;

class VstEditorParseTest extends TestCase
{
    public function test_koma_dan_titik_desimal_diterima(): void
    {
        $editor = new VstEditor;

        $this->assertSame(2.5, $editor->parseHours('2,5'));
        $this->assertSame(2.5, $editor->parseHours('2.5'));
    }

    public function test_input_100_ditolak_ac_05_6(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new VstEditor)->parseHours('100');
    }

    public function test_nol_koma_satu_diterima_dan_nol_ditolak(): void
    {
        $editor = new VstEditor;

        $this->assertSame(0.1, $editor->parseHours('0,1'));
        $this->expectException(\InvalidArgumentException::class);
        $editor->parseHours('0');
    }

    public function test_teks_bukan_angka_ditolak(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new VstEditor)->parseHours('abc');
    }
}
