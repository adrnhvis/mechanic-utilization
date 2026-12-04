<?php

namespace Tests\Feature\Dashboard;

use App\Enums\ImportStatus;
use App\Models\Import;
use App\Models\JobBlock;
use App\Models\Mechanic;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\Metrics\MetricsService;
use App\Services\Settings\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MetricsServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_metrik_periode_dari_data_kecil_sesuai_hitungan_tangan(): void
    {
        $import = Import::query()->create([
            'user_id' => User::factory()->create()->id, 'original_filename' => 'n.xlsx', 'stored_path' => 'n.xlsx',
            'file_hash' => str_repeat('m', 64), 'period_year' => 2026, 'period_month' => 11,
            'status' => ImportStatus::Completed, 'is_active' => true,
        ]);
        $mp = Mechanic::query()->create(['code' => 'MP', 'name' => 'MP', 'name_normalized' => 'mp', 'is_registered' => true]);

        // Satu hari (2026-11-02) dengan 2 blok dan log yang mencakup 2490 menit recorded.
        $logs = [
            ['mo' => 'MO1', 'menit' => 2190, 'travel' => false],
            ['mo' => 'MO2', 'menit' => 300, 'travel' => true],
        ];
        foreach ($logs as $i => $l) {
            WorkLog::query()->create([
                'import_id' => $import->id, 'sheet_name' => '02', 'excel_row' => 6 + $i, 'row_seq' => $i,
                'work_date' => '2026-11-02', 'period_year' => 2026, 'period_month' => 11, 'iso_year' => 2026, 'iso_week' => 45,
                'shift' => 'morning', 'mechanic_id' => $mp->id, 'mo_number' => $l['mo'], 'duration_minutes' => $l['menit'],
                'is_duration_valid' => true, 'is_waiting_travel' => $l['travel'],
            ]);
            JobBlock::query()->create([
                'job_block_code' => "2026-11-02|S1|MP|{$l['mo']}|1", 'display_job_id' => "02|S1|MP|{$i}",
                'import_id' => $import->id, 'work_date' => '2026-11-02', 'period_year' => 2026, 'period_month' => 11,
                'shift' => 'morning', 'mechanic_id' => $mp->id, 'mo_number' => $l['mo'], 'seq' => 1, 'entry_count' => 1,
                'total_minutes' => $l['menit'], 'vst_excel_minutes' => $l['menit'] + 30, 'vst_excel_count' => 1,
                'exceeds_shift_limit' => false,
            ]);
        }

        // Billed harian = 2 x 480 x 3 = 2880, D = 1 hari covered dari DailyWorkload yang belum dibuat,
        // jadi D diatur lewat Calendar agar hasilnya deterministik.
        app(SettingsRepository::class)->current()->update(['day_basis' => 'calendar']);
        $m = app(MetricsService::class)->forPeriod(2026, 11);

        $this->assertSame(30 * 2 * 480 * 3, $m['billed_minutes']);
        $this->assertSame(2490, $m['recorded_minutes']);
        $this->assertSame(2, $m['block_count']);
        $this->assertSame(300, $m['waiting_travel_minutes']);
        $this->assertSame(2, $m['active_mo_count']);
    }

    public function test_hari_terakhir_periode_ikut_dihitung_recorded_dan_blok(): void
    {
        $import = Import::query()->create([
            'user_id' => User::factory()->create()->id, 'original_filename' => 'l.xlsx', 'stored_path' => 'l.xlsx',
            'file_hash' => str_repeat('l', 64), 'period_year' => 2026, 'period_month' => 11,
            'status' => ImportStatus::Completed, 'is_active' => true,
        ]);
        $mp = Mechanic::query()->create(['code' => 'ZZ', 'name' => 'ZZ', 'name_normalized' => 'zz', 'is_registered' => true]);

        // Hari terakhir bulan (30 November). Batas akhir harus tetap ikut.
        WorkLog::query()->create([
            'import_id' => $import->id, 'sheet_name' => '30', 'excel_row' => 6, 'row_seq' => 0,
            'work_date' => '2026-11-30', 'period_year' => 2026, 'period_month' => 11, 'iso_year' => 2026, 'iso_week' => 48,
            'shift' => 'morning', 'mechanic_id' => $mp->id, 'mo_number' => 'MOAKHIR', 'duration_minutes' => 120, 'is_duration_valid' => true,
        ]);
        JobBlock::query()->create([
            'job_block_code' => '2026-11-30|S1|ZZ|MOAKHIR|1', 'display_job_id' => '30|S1|ZZ|1', 'import_id' => $import->id,
            'work_date' => '2026-11-30', 'period_year' => 2026, 'period_month' => 11, 'shift' => 'morning',
            'mechanic_id' => $mp->id, 'mo_number' => 'MOAKHIR', 'seq' => 1, 'entry_count' => 1, 'total_minutes' => 120,
            'vst_excel_count' => 0, 'exceeds_shift_limit' => false,
        ]);

        app(SettingsRepository::class)->current()->update(['day_basis' => 'calendar']);
        $m = app(MetricsService::class)->forPeriod(2026, 11);

        $this->assertSame(120, $m['recorded_minutes'], 'Log tanggal 30 harus ikut.');
        $this->assertSame(1, $m['block_count'], 'Blok tanggal 30 harus ikut.');
    }

    public function test_import_non_aktif_tidak_ikut_dihitung(): void
    {
        $aktif = Import::query()->create([
            'user_id' => User::factory()->create()->id, 'original_filename' => 'a.xlsx', 'stored_path' => 'a.xlsx',
            'file_hash' => str_repeat('a', 64), 'period_year' => 2026, 'period_month' => 11,
            'status' => ImportStatus::Completed, 'is_active' => true,
        ]);
        $lama = Import::query()->create([
            'user_id' => User::factory()->create()->id, 'original_filename' => 'o.xlsx', 'stored_path' => 'o.xlsx',
            'file_hash' => str_repeat('o', 64), 'period_year' => 2026, 'period_month' => 11,
            'status' => ImportStatus::Completed, 'is_active' => false,
        ]);
        foreach ([$aktif, $lama] as $imp) {
            WorkLog::query()->create([
                'import_id' => $imp->id, 'sheet_name' => '02', 'excel_row' => 6, 'row_seq' => 0,
                'work_date' => '2026-11-02', 'period_year' => 2026, 'period_month' => 11, 'iso_year' => 2026, 'iso_week' => 45,
                'shift' => 'morning', 'mo_number' => 'MOX', 'duration_minutes' => 100, 'is_duration_valid' => true,
            ]);
        }

        app(SettingsRepository::class)->current()->update(['day_basis' => 'calendar']);
        $m = app(MetricsService::class)->forPeriod(2026, 11);

        $this->assertSame(100, $m['recorded_minutes'], 'Hanya log import aktif yang dihitung.');
    }
}
