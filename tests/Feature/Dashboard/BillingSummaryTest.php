<?php

namespace Tests\Feature\Dashboard;

use App\Enums\ImportStatus;
use App\Filament\Widgets\BillingSummaryTable;
use App\Models\Import;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\Settings\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BillingSummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_tabel_billing_menampilkan_angka_contoh_baku(): void
    {
        $this->actingAs(User::factory()->create());
        $import = Import::query()->create([
            'user_id' => User::factory()->create()->id, 'original_filename' => 'bl.xlsx', 'stored_path' => 'bl.xlsx',
            'file_hash' => str_repeat('q', 64), 'period_year' => 2026, 'period_month' => 11,
            'status' => ImportStatus::Completed, 'is_active' => true,
        ]);
        WorkLog::query()->create([
            'import_id' => $import->id, 'sheet_name' => '02', 'excel_row' => 6, 'row_seq' => 0,
            'work_date' => '2026-11-02', 'period_year' => 2026, 'period_month' => 11, 'iso_year' => 2026, 'iso_week' => 45,
            'shift' => 'morning', 'mo_number' => 'MO1', 'duration_minutes' => 60480, 'is_duration_valid' => true,
        ]);
        // Kalender supaya D = 30 (contoh baku PRD §9.1).
        app(SettingsRepository::class)->current()->update(['day_basis' => 'calendar']);

        Livewire::test(BillingSummaryTable::class, ['pageFilters' => ['year' => 2026, 'month' => 11]])
            ->assertSee('Billing &amp; Jam Kontrak', false)
            ->assertSee('282.857.143')
            ->assertSee('196.429')
            ->assertSee('1.440,00 jam')
            ->assertSee('Cek jam per shift');
    }
}
