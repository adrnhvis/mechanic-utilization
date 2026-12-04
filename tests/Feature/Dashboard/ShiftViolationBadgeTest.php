<?php

namespace Tests\Feature\Dashboard;

use App\Enums\ImportStatus;
use App\Enums\Severity;
use App\Filament\Widgets\BillingSummaryTable;
use App\Models\Anomaly;
use App\Models\Import;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\Settings\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ShiftViolationBadgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_ac_08_3_badge_tiga_pelanggaran_shift_dan_tautannya(): void
    {
        $this->actingAs(User::factory()->create());
        $import = Import::query()->create([
            'user_id' => User::factory()->create()->id, 'original_filename' => 'b.xlsx', 'stored_path' => 'b.xlsx',
            'file_hash' => str_repeat('b', 64), 'period_year' => 2026, 'period_month' => 11,
            'status' => ImportStatus::Completed, 'is_active' => true,
        ]);
        WorkLog::query()->create([
            'import_id' => $import->id, 'sheet_name' => '02', 'excel_row' => 6, 'row_seq' => 0,
            'work_date' => '2026-11-02', 'period_year' => 2026, 'period_month' => 11, 'iso_year' => 2026, 'iso_week' => 45,
            'shift' => 'morning', 'mo_number' => 'MO1', 'duration_minutes' => 60, 'is_duration_valid' => true,
        ]);
        app(SettingsRepository::class)->current()->update(['day_basis' => 'calendar']);

        for ($i = 1; $i <= 3; $i++) {
            Anomaly::query()->create([
                'import_id' => $import->id, 'code' => 'EXCEEDS_MAX_SHIFT_HOURS', 'severity' => Severity::Warning,
                'sheet_name' => '02', 'excel_row' => 6 + $i, 'work_date' => '2026-11-0'.$i,
                'message' => 'Melebihi jam shift', 'context' => ['jam' => 9],
            ]);
        }

        Livewire::test(BillingSummaryTable::class, ['pageFilters' => ['year' => 2026, 'month' => 11]])
            ->assertSee('⚠ 3 shift mekanik > 8 jam', false)
            ->assertSeeHtml('tableFilters%5Bcode%5D%5Bvalues%5D%5B0%5D=EXCEEDS_MAX_SHIFT_HOURS');
    }
}
