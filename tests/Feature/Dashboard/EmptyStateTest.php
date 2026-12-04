<?php

namespace Tests\Feature\Dashboard;

use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\EmptyDashboardCard;
use App\Models\DailyWorkload;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EmptyStateTest extends TestCase
{
    use RefreshDatabase;

    public function test_periode_tanpa_data_hanya_menampilkan_kartu_kosong(): void
    {
        $this->actingAs(User::factory()->create());

        // Widget dimuat lazy: halaman hanya memuat placeholder, jadi cabang diuji lewat wire:name.
        Livewire::test(Dashboard::class)
            ->set('filters.year', 2026)
            ->set('filters.month', 11)
            ->assertSeeHtml('wire:name="App\\Filament\\Widgets\\EmptyDashboardCard"')
            ->assertDontSeeHtml('wire:name="App\\Filament\\Widgets\\KpiOverview"');
    }

    public function test_isi_kartu_kosong_menyebut_periode_dan_tautan_import(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(EmptyDashboardCard::class, ['pageFilters' => ['year' => 2026, 'month' => 11]])
            ->assertSee('Belum ada data untuk November 2026')
            ->assertSee('Import Excel');
    }

    public function test_periode_dengan_data_tidak_menampilkan_kartu_kosong(): void
    {
        $this->actingAs(User::factory()->create());
        DailyWorkload::query()->create([
            'work_date' => '2026-11-01', 'period_year' => 2026, 'period_month' => 11,
            'iso_year' => 2026, 'iso_week' => 44, 'has_data' => true, 'built_at' => now(),
        ]);

        Livewire::test(Dashboard::class)
            ->set('filters.year', 2026)
            ->set('filters.month', 11)
            ->assertSeeHtml('wire:name="App\\Filament\\Widgets\\KpiOverview"')
            ->assertDontSeeHtml('wire:name="App\\Filament\\Widgets\\EmptyDashboardCard"');
    }
}
