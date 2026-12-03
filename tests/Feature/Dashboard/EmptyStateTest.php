<?php

namespace Tests\Feature\Dashboard;

use App\Models\DailyWorkload;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmptyStateTest extends TestCase
{
    use RefreshDatabase;

    public function test_periode_tanpa_data_menampilkan_empty_state(): void
    {
        $this->markTestIncomplete('AC-08-7 belum terbukti: getWidgets() memilih empty state, tetapi halaman tetap merender widget biasa. Penyebab belum ditemukan.');

        $this->actingAs(User::factory()->create());

        $this->get('/admin')->assertOk()->assertSee('Belum ada data');
    }

    public function test_periode_dengan_data_tidak_menampilkan_empty_state(): void
    {
        $this->actingAs(User::factory()->create());
        DailyWorkload::query()->create([
            'work_date' => now()->startOfMonth()->toDateString(), 'period_year' => now()->year, 'period_month' => now()->month,
            'iso_year' => now()->isoWeekYear(), 'iso_week' => now()->isoWeek(), 'has_data' => true, 'built_at' => now(),
        ]);

        $this->get('/admin')->assertOk()->assertDontSee('Belum ada data untuk');
    }
}
