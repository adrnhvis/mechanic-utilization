<?php

namespace Tests\Feature\Dashboard;

use App\Enums\ImportStatus;
use App\Models\DailyWorkload;
use App\Models\Import;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\Metrics\MetricsService;
use App\Services\Settings\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MissingDaysTest extends TestCase
{
    use RefreshDatabase;

    public function test_hari_tanpa_catatan_dalam_rentang_covered_terdeteksi(): void
    {
        $import = Import::query()->create([
            'user_id' => User::factory()->create()->id, 'original_filename' => 'm.xlsx', 'stored_path' => 'm.xlsx',
            'file_hash' => str_repeat('n', 64), 'period_year' => 2026, 'period_month' => 11,
            'status' => ImportStatus::Completed, 'is_active' => true,
        ]);

        // Data hari 1, 2, dan 4. Hari 3 kosong. Covered = 4 hari (sampai tanggal 4).
        foreach (['2026-11-01', '2026-11-02', '2026-11-04'] as $i => $tgl) {
            WorkLog::query()->create([
                'import_id' => $import->id, 'sheet_name' => substr($tgl, 8, 2), 'excel_row' => 6, 'row_seq' => $i,
                'work_date' => $tgl, 'period_year' => 2026, 'period_month' => 11, 'iso_year' => 2026, 'iso_week' => 44,
                'shift' => 'morning', 'duration_minutes' => 60, 'is_duration_valid' => true,
            ]);
        }

        // Pipeline nyata membangun daily_workloads per tanggal. Covered membacanya (PeriodResolver).
        foreach (['2026-11-01', '2026-11-02', '2026-11-03', '2026-11-04'] as $tgl) {
            DailyWorkload::query()->create([
                'work_date' => $tgl, 'period_year' => 2026, 'period_month' => 11, 'iso_year' => 2026, 'iso_week' => 44,
                'has_data' => $tgl !== '2026-11-03', 'built_at' => now(),
            ]);
        }

        app(SettingsRepository::class)->current()->update(['day_basis' => 'covered']);
        $m = app(MetricsService::class)->forPeriod(2026, 11);

        $this->assertSame(['2026-11-03'], $m['missing_days']);
        $this->assertSame(4, $m['days']);
    }
}
