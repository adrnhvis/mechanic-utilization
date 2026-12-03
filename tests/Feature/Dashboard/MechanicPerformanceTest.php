<?php

namespace Tests\Feature\Dashboard;

use App\Enums\ImportStatus;
use App\Models\Import;
use App\Models\Mechanic;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\Metrics\MetricsService;
use App\Services\Settings\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MechanicPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_utilisasi_mekanik_memakai_shift_tercatat_sebagai_penyebut(): void
    {
        $import = Import::query()->create([
            'user_id' => User::factory()->create()->id, 'original_filename' => 'mp.xlsx', 'stored_path' => 'mp.xlsx',
            'file_hash' => str_repeat('p', 64), 'period_year' => 2026, 'period_month' => 11,
            'status' => ImportStatus::Completed, 'is_active' => true,
        ]);
        $mp = Mechanic::query()->create(['code' => 'MP', 'name' => 'Mulani', 'name_normalized' => 'mulani', 'is_registered' => true]);

        // MP bekerja 2 shift (dua hari), total 480 + 240 = 720 menit.
        // Penyebut = 2 shift × 480 = 960 menit. Utilisasi = 720 ÷ 960 = 75,00%.
        foreach ([['2026-11-02', 'morning', 480], ['2026-11-03', 'morning', 240]] as $i => [$tgl, $shift, $menit]) {
            WorkLog::query()->create([
                'import_id' => $import->id, 'sheet_name' => '02', 'excel_row' => 6 + $i, 'row_seq' => $i,
                'work_date' => $tgl, 'period_year' => 2026, 'period_month' => 11, 'iso_year' => 2026, 'iso_week' => 45,
                'shift' => $shift, 'mechanic_id' => $mp->id, 'mo_number' => "M{$i}", 'duration_minutes' => $menit, 'is_duration_valid' => true,
            ]);
        }
        app(SettingsRepository::class)->current()->update(['day_basis' => 'calendar']);

        $r = collect(app(MetricsService::class)->forPeriod(2026, 11)['per_mechanic'])->firstWhere('code', 'MP');

        $this->assertSame(2, $r['shifts_worked']);
        $this->assertSame(720, $r['recorded_minutes']);
        $this->assertSame(7500, $r['utilization_bp']);
    }
}
