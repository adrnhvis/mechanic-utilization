<?php

namespace Tests\Feature\Dashboard;

use App\Enums\ImportStatus;
use App\Filament\Pages\Dashboard;
use App\Models\Import;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardPageTest extends TestCase
{
    use RefreshDatabase;

    private function import(int $tahun, int $bulan, bool $aktif = true): void
    {
        Import::query()->create([
            'user_id' => User::factory()->create()->id, 'original_filename' => "d{$tahun}{$bulan}.xlsx",
            'stored_path' => "d{$tahun}{$bulan}.xlsx", 'file_hash' => str_repeat((string) $bulan, 64),
            'period_year' => $tahun, 'period_month' => $bulan, 'status' => ImportStatus::Completed, 'is_active' => $aktif,
        ]);
    }

    public function test_dashboard_bisa_dibuka(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin')->assertOk();
    }

    public function test_default_filter_menunjuk_bulan_terakhir_yang_punya_import_aktif(): void
    {
        $this->actingAs(User::factory()->create());
        $this->import(2026, 10);
        $this->import(2026, 11);
        $this->import(2026, 12, aktif: false);

        Livewire::test(Dashboard::class)
            ->assertSet('filters.year', 2026)
            ->assertSet('filters.month', 11);
    }
}
