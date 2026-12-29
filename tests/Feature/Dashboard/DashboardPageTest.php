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

    public function test_dashboard_ringkas_hanya_menampilkan_jam_kerja_mekanik_dan_shift(): void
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
            ->assertSee('Utilisasi & Efisiensi Mekanik')
            ->assertSee('Jam Kerja per Shift')
            ->assertSeeHtml('wire:name="App\\Filament\\Widgets\\KpiOverview"')
            ->assertSeeHtml('wire:name="App\\Filament\\Widgets\\MechanicPerformanceTable"')
            ->assertSeeHtml('wire:name="App\\Filament\\Widgets\\ShiftAnalysisTable"')
            ->assertDontSeeHtml('wire:name="App\\Filament\\Widgets\\BillingSummaryTable"')
            ->assertDontSeeHtml('wire:name="App\\Filament\\Widgets\\WorkOrderSummary"')
            ->assertDontSeeHtml('wire:name="App\\Filament\\Widgets\\JobEfficiencySummary"')
            ->assertDontSeeHtml('wire:name="App\\Filament\\Widgets\\TroubleshootingSummary"')
            ->assertDontSeeHtml('wire:name="App\\Filament\\Widgets\\PeriodBreakdownTable"')
            ->assertDontSeeHtml('wire:name="App\\Filament\\Widgets\\PeriodBreakdownChart"')
            ->assertDontSeeHtml('wire:name="App\\Filament\\Widgets\\LatestCapacityCard"')
            ->assertDontSeeHtml('wire:name="App\\Filament\\Widgets\\DataQualityPanel"')
            ->assertDontSeeHtml('wire:name="App\\Filament\\Widgets\\EmployeeOverview"');
    }
}
