<?php

namespace Tests\Feature\Dashboard;

use App\Enums\ImportStatus;
use App\Models\Import;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\Metrics\MetricsService;
use App\Services\Settings\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftAnalysisTest extends TestCase
{
    use RefreshDatabase;

    public function test_per_shift_billed_dan_recorded_sesuai_hitungan(): void
    {
        $import = Import::query()->create([
            'user_id' => User::factory()->create()->id, 'original_filename' => 's.xlsx', 'stored_path' => 's.xlsx',
            'file_hash' => str_repeat('s', 64), 'period_year' => 2026, 'period_month' => 11,
            'status' => ImportStatus::Completed, 'is_active' => true,
        ]);
        // Morning 360 menit, Evening 336 menit (dua hari).
        foreach ([['morning', 360], ['evening', 336]] as $i => [$shift, $menit]) {
            WorkLog::query()->create([
                'import_id' => $import->id, 'sheet_name' => '02', 'excel_row' => 6 + $i, 'row_seq' => $i,
                'work_date' => '2026-11-02', 'period_year' => 2026, 'period_month' => 11, 'iso_year' => 2026, 'iso_week' => 45,
                'shift' => $shift, 'mo_number' => "M{$i}", 'duration_minutes' => $menit, 'is_duration_valid' => true,
            ]);
        }
        app(SettingsRepository::class)->current()->update(['day_basis' => 'calendar']);

        $ps = app(MetricsService::class)->forPeriod(2026, 11);
        $shift = $ps['per_shift'];

        // Billed per shift = 30 × 2 × 480 = 28.800. Morning: 360 ÷ 28.800 = 1,25% = 125 bp.
        $this->assertSame(28800, $shift['morning']['billed']);
        $this->assertSame(360, $shift['morning']['recorded']);
        $this->assertSame(125, $shift['morning']['utilization_bp']);
        $this->assertSame(336, $shift['evening']['recorded']);
        $this->assertSame(0, $shift['overnight']['recorded']);

        // AC-08-9: Σ Recorded per shift sama dengan Recorded total periode.
        $this->assertSame(
            $ps['recorded_minutes'],
            array_sum(array_column($shift, 'recorded')),
            'Σ Recorded per shift harus sama dengan Recorded total.',
        );
    }
}
