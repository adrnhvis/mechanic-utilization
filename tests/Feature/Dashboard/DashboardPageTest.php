<?php

namespace Tests\Feature\Dashboard;

use App\Enums\ImportStatus;
use App\Filament\Pages\Dashboard;
use App\Models\DailyWorkload;
use App\Models\Import;
use App\Models\User;
use Carbon\CarbonImmutable;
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

    public function test_dashboard_dikelompokkan_per_bagian_dan_tanpa_widget_duplikat(): void
    {
        $this->actingAs(User::factory()->create());
        $this->import(2026, 11);
        DailyWorkload::query()->create([
            'work_date' => CarbonImmutable::create(2026, 11, 1)->toDateString(),
            'period_year' => 2026, 'period_month' => 11, 'iso_year' => 2026, 'iso_week' => 44,
            'has_data' => true, 'active_mo_count' => 1, 'vst_demand_minutes' => 1000,
            'backlog_pending_mo' => 0, 'waiting_travel_ratio_bp' => 1000, 'active_mechanic_count' => 2,
            'vst_default_minutes' => 0, 'backlog_vst_minutes' => 0, 'is_censored' => false, 'built_at' => now(),
        ]);

        Livewire::test(Dashboard::class)
            ->assertSee('Kontrak & Utilisasi')
            ->assertSee('Penyelesaian MO')
            ->assertSee('Efisiensi & Troubleshooting')
            ->assertSee('Analisis Mekanik & Tren Periode')
            ->assertSee('Kualitas Data & Kapasitas')
            ->assertSeeHtml('wire:name="App\\Filament\\Widgets\\WorkOrderSummary"')
            ->assertSeeHtml('wire:name="App\\Filament\\Widgets\\TroubleshootingSummary"')
            ->assertDontSeeHtml('wire:name="App\\Filament\\Widgets\\EmployeeOverview"')
            ->assertDontSeeHtml('wire:name="App\\Filament\\Widgets\\RecordedIdleChart"')
            ->assertDontSeeHtml('wire:name="App\\Filament\\Widgets\\WorkOrderStatusChart"')
            ->assertDontSeeHtml('wire:name="App\\Filament\\Widgets\\MonthlyTrendChart"');
    }
}
