<?php

namespace Tests\Unit\Support;

use App\Support\Format;
use Tests\TestCase;

class FormatTest extends TestCase
{
    public function test_jam_dari_menit_dengan_dua_desimal_koma(): void
    {
        $this->assertSame('8,50', Format::hours(510));
        $this->assertSame('1.008,00', Format::hours(60480));
    }

    public function test_persen_dari_basis_point(): void
    {
        $this->assertSame('70,0%', Format::percent(7000));
        $this->assertSame('87,5%', Format::percent(8750));
    }

    public function test_rupiah_tanpa_desimal(): void
    {
        $this->assertSame('Rp198.000.000', Format::rupiah(198000000));
    }

    public function test_null_menjadi_strip(): void
    {
        $this->assertSame('—', Format::hours(null));
        $this->assertSame('—', Format::percent(null));
        $this->assertSame('—', Format::rupiah(null));
    }

    public function test_rasio_penyebut_nol_menjadi_null(): void
    {
        $this->assertNull(Format::ratioBasisPoints(10, 0));
        // 630 / 720 = 0,875 = 8750 basis point
        $this->assertSame(8750, Format::ratioBasisPoints(630, 720));
    }
}
