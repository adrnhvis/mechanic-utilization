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

class PeriodBreakdownTest extends TestCase
{
    use RefreshDatabase;

    public function test_minggu_tanpa_data_tidak_ditampilkan_dan_w1_sesuai_contoh(): void
    {
        $import = Import::query()->create([
            'user_id' => User::factory()->create()->id, 'original_filename' => 'w.xlsx', 'stored_path' => 'w.xlsx',
            'file_hash' => str_repeat('w', 64), 'period_year' => 2026, 'period_month' => 11,
            'status' => ImportStatus::Completed, 'is_active' => true,
        ]);

        // Hari 1–7 covered dengan 14.114 menit recorded (contoh baku W1 = 70,0%). Hari 8–14 tanpa data sama sekali.
        for ($d = 1; $d <= 7; $d++) {
            DailyWorkload::query()->create([
                'work_date' => sprintf('2026-11-%02d', $d), 'period_year' => 2026, 'period_month' => 11,
                'iso_year' => 2026, 'iso_week' => 44, 'has_data' => true, 'built_at' => now(),
            ]);
        }
        WorkLog::query()->create([
            'import_id' => $import->id, 'sheet_name' => '01', 'excel_row' => 6, 'row_seq' => 0,
            'work_date' => '2026-11-01', 'period_year' => 2026, 'period_month' => 11, 'iso_year' => 2026, 'iso_week' => 44,
            'shift' => 'morning', 'mo_number' => 'MO1', 'duration_minutes' => 14114, 'is_duration_valid' => true,
        ]);

        app(SettingsRepository::class)->current()->update(['day_basis' => 'covered']);
        $b = app(MetricsService::class)->forPeriod(2026, 11)['breakdown'];

        $this->assertCount(1, $b, 'Minggu 2 tanpa data tidak boleh muncul.');
        $this->assertSame('W1', $b[0]['label']);
        $this->assertSame(7, $b[0]['days']);
        $this->assertSame(20160, $b[0]['billed_minutes']);
        $this->assertSame(7001, $b[0]['utilization_bp']);
        $this->assertSame(66000000, $b[0]['fee_rupiah']);
    }

    public function test_hari_kosong_di_tengah_minggu_tetap_dihitung_covered(): void
    {
        $import = Import::query()->create([
            'user_id' => User::factory()->create()->id, 'original_filename' => 'k.xlsx', 'stored_path' => 'k.xlsx',
            'file_hash' => str_repeat('k', 64), 'period_year' => 2026, 'period_month' => 11,
            'status' => ImportStatus::Completed, 'is_active' => true,
        ]);

        // Hari 1–14 dengan hari 13 tanpa data (has_data = false). Covered = 1–14 = 14 hari, sama dengan PeriodResolver.
        for ($d = 1; $d <= 14; $d++) {
            DailyWorkload::query()->create([
                'work_date' => sprintf('2026-11-%02d', $d), 'period_year' => 2026, 'period_month' => 11,
                'iso_year' => 2026, 'iso_week' => 44, 'has_data' => $d !== 13, 'built_at' => now(),
            ]);
        }
        WorkLog::query()->create([
            'import_id' => $import->id, 'sheet_name' => '01', 'excel_row' => 6, 'row_seq' => 0,
            'work_date' => '2026-11-01', 'period_year' => 2026, 'period_month' => 11, 'iso_year' => 2026, 'iso_week' => 44,
            'shift' => 'morning', 'mo_number' => 'MO1', 'duration_minutes' => 600, 'is_duration_valid' => true,
        ]);

        app(SettingsRepository::class)->current()->update(['day_basis' => 'covered']);
        $periode = app(MetricsService::class)->forPeriod(2026, 11);
        $b = $periode['breakdown'];

        $this->assertSame(7, $b[0]['days']);
        $this->assertSame(7, $b[1]['days'], 'Minggu 2 harus memuat hari 8–14 termasuk hari kosong 13.');
        $this->assertSame(14, $periode['days']);
        $this->assertSame($periode['days'], array_sum(array_column($b, 'days')), 'Jumlah hari baris harus sama dengan periode.');
        $this->assertSame($periode['billed_minutes'], array_sum(array_column($b, 'billed_minutes')), 'Jumlah billed baris harus sama dengan periode.');
    }
}
