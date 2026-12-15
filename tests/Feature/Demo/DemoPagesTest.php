<?php

namespace Tests\Feature\Demo;

use App\Models\ClusteringRun;
use App\Models\DailyWorkload;
use App\Models\Import;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_demo_menampilkan_daftar_fitur(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin/demo')
            ->assertOk()
            ->assertSee('Demo Fitur')
            ->assertSee('Dashboard')
            ->assertSee('Input Kerja')
            ->assertSee('Anomali')
            ->assertSee('K-Means (pilih k)')
            ->assertSee('Karyawan & Akun');
    }

    public function test_setiap_demo_dapat_dibuka_dan_menampilkan_data_contoh(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/demo/dashboard')->assertOk()->assertSee('KPI Utama (contoh)');
        $this->get('/admin/demo/input-kerja')->assertOk()->assertSee('Alur Input Kerja Manual');
        $this->get('/admin/demo/anomali')->assertOk()->assertSee('Durasi melebihi shift');
        $this->get('/admin/demo/k-means')->assertOk()->assertSee('Dipilih manual');
        $this->get('/admin/demo/karyawan')->assertOk()->assertSee('Punya akun mobile');
    }

    public function test_demo_tidak_menulis_data_operasional(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['/admin/demo/dashboard', '/admin/demo/input-kerja', '/admin/demo/anomali', '/admin/demo/k-means', '/admin/demo/karyawan'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->assertSame(0, Import::query()->count());
        $this->assertSame(0, DailyWorkload::query()->count());
        $this->assertSame(0, ClusteringRun::query()->count());
    }
}
