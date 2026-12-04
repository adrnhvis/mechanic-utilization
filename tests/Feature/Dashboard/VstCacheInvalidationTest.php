<?php

namespace Tests\Feature\Dashboard;

use App\Enums\ImportStatus;
use App\Models\DailyWorkload;
use App\Models\Import;
use App\Models\JobBlock;
use App\Models\Mechanic;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\Blocks\VstEditor;
use App\Services\Metrics\MetricsService;
use App\Services\Settings\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VstCacheInvalidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_ac_08_8_edit_vst_mengubah_efficiency_pada_pembacaan_berikutnya(): void
    {
        $user = User::factory()->create();
        $import = Import::query()->create([
            'user_id' => $user->id, 'original_filename' => 'v.xlsx', 'stored_path' => 'v.xlsx',
            'file_hash' => str_repeat('v', 64), 'period_year' => 2026, 'period_month' => 11,
            'status' => ImportStatus::Completed, 'is_active' => true,
        ]);
        DailyWorkload::query()->create([
            'work_date' => '2026-11-05', 'period_year' => 2026, 'period_month' => 11,
            'iso_year' => 2026, 'iso_week' => 45, 'has_data' => true, 'built_at' => now(),
        ]);
        WorkLog::query()->create([
            'import_id' => $import->id, 'sheet_name' => '05', 'excel_row' => 6, 'row_seq' => 0,
            'work_date' => '2026-11-05', 'period_year' => 2026, 'period_month' => 11, 'iso_year' => 2026, 'iso_week' => 45,
            'shift' => 'morning', 'mo_number' => '201961600001', 'duration_minutes' => 300, 'is_duration_valid' => true,
        ]);
        $mekanik = Mechanic::query()->create(['code' => 'MP', 'name' => 'Mulani P Manullang', 'name_normalized' => 'mulani p manullang', 'is_registered' => true]);
        $block = JobBlock::query()->create([
            'job_block_code' => '2026-11-05|S1|MP|201961600001|1', 'display_job_id' => '05|S1|MP|1',
            'import_id' => $import->id, 'work_date' => '2026-11-05', 'period_year' => 2026, 'period_month' => 11,
            'shift' => 'morning', 'mechanic_id' => $mekanik->id, 'mo_number' => '201961600001', 'seq' => 1,
            'entry_count' => 1, 'total_minutes' => 300, 'vst_excel_minutes' => null, 'vst_excel_count' => 0,
            'exceeds_shift_limit' => false,
        ]);
        app(SettingsRepository::class)->current()->update(['day_basis' => 'covered']);

        $sebelum = app(MetricsService::class)->forPeriod(2026, 11)['efficiency_bp'];

        // VST default 480 menit (8 jam) lebih besar dari 300 menit aktual → efisiensi di atas 100%.
        // Set manual 2,5 jam = 150 menit. Efisiensi harus turun.
        app(VstEditor::class)->set($block, '2,5', $user);

        $sesudah = app(MetricsService::class)->forPeriod(2026, 11)['efficiency_bp'];

        $this->assertNotSame($sebelum, $sesudah, 'Efficiency harus ikut berubah setelah VST diedit.');
        $this->assertSame(5000, $sesudah, '150 menit VST ÷ 300 menit aktual = 50,0%.');
    }
}
