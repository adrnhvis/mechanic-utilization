<?php

namespace Tests\Feature\Dashboard;

use App\Enums\ImportStatus;
use App\Filament\Widgets\TroubleshootingSummary;
use App\Models\Import;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\Settings\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TroubleshootingSummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_troubleshooting_dibandingkan_dengan_standar_jam(): void
    {
        $this->actingAs(User::factory()->create());
        $import = Import::query()->create([
            'user_id' => User::factory()->create()->id, 'original_filename' => 'ts.xlsx', 'stored_path' => 'ts.xlsx',
            'file_hash' => str_repeat('t', 64), 'period_year' => 2026, 'period_month' => 11,
            'status' => ImportStatus::Completed, 'is_active' => true,
        ]);

        // T/S 120 menit (di bawah standar 180) dan 240 menit (melebihi standar); satu Repair diabaikan.
        foreach ([['Troubleshooting', 120], ['Troubleshooting', 240], ['Repair', 300]] as $i => [$kategori, $menit]) {
            WorkLog::query()->create([
                'import_id' => $import->id, 'sheet_name' => '02', 'excel_row' => 6 + $i, 'row_seq' => $i,
                'work_date' => '2026-11-02', 'period_year' => 2026, 'period_month' => 11, 'iso_year' => 2026, 'iso_week' => 45,
                'shift' => 'morning', 'mo_number' => 'MO'.($i + 1), 'job_category' => $kategori,
                'duration_minutes' => $menit, 'is_duration_valid' => true,
            ]);
        }

        app(SettingsRepository::class)->current()->update(['ts_standard_minutes' => 180]);

        Livewire::test(TroubleshootingSummary::class, ['pageFilters' => ['year' => 2026, 'month' => 11]])
            ->assertSee('Troubleshooting vs Standar')
            ->assertSee('Total pekerjaan T/S')
            ->assertSee('3,00 jam')
            ->assertSee('6,00 jam')
            ->assertSee('T/S > standar (perlu validasi)');
    }
}
