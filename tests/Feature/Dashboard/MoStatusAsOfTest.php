<?php

namespace Tests\Feature\Dashboard;

use App\Enums\ImportStatus;
use App\Enums\PendingReason;
use App\Enums\StatusHit;
use App\Models\Import;
use App\Models\JobBlock;
use App\Models\Mechanic;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\Metrics\MetricsService;
use App\Services\Settings\SettingsRepository;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MoStatusAsOfTest extends TestCase
{
    use RefreshDatabase;

    public function test_ac_08_2_mo_pending_di_akhir_november_tetap_pending_walau_done_3_desember(): void
    {
        $import = Import::query()->create([
            'user_id' => User::factory()->create()->id, 'original_filename' => 'mo.xlsx', 'stored_path' => 'mo.xlsx',
            'file_hash' => str_repeat('m', 64), 'period_year' => 2026, 'period_month' => 11,
            'status' => ImportStatus::Completed, 'is_active' => true,
        ]);

        // MO yang sama: Pending 30 Nov (Waiting Part), lalu Done 3 Des. Periode November harus melihat status as-of 30 Nov.
        WorkLog::query()->create($this->log($import, 'MO-A', '2026-11-30', 'S1', 6, StatusHit::Pending, PendingReason::WaitingPart));
        WorkLog::query()->create($this->log($import, 'MO-A', '2026-12-03', 'S1', 6, StatusHit::Done, null));

        // MO aktif dihitung dari job_blocks (mo_number), jadi blok periode November juga dibuat.
        $mekanik = Mechanic::query()->create(['code' => 'MP', 'name' => 'Mulani P Manullang', 'name_normalized' => 'mulani p manullang', 'is_registered' => true]);
        JobBlock::query()->create([
            'job_block_code' => '2026-11-30|S1|MP|MO-A|1', 'display_job_id' => '30|S1|MP|1', 'import_id' => $import->id,
            'work_date' => '2026-11-30', 'period_year' => 2026, 'period_month' => 11, 'shift' => 'morning',
            'mechanic_id' => $mekanik->id, 'mo_number' => 'MO-A', 'seq' => 1, 'entry_count' => 1, 'total_minutes' => 60,
            'vst_excel_minutes' => null, 'vst_excel_count' => 0, 'exceeds_shift_limit' => false,
        ]);

        app(SettingsRepository::class)->current()->update(['day_basis' => 'calendar']);

        $m = app(MetricsService::class)->forPeriod(2026, 11);

        $this->assertSame(1, $m['active_mo_count']);
        $this->assertSame(0, $m['mo_done'], 'MO belum Done per 30 Nov.');
        $this->assertSame(1, $m['mo_pending'], 'MO terhitung Pending pada periode November.');
        $this->assertSame(1, $m['mo_pending_breakdown']['waiting_part']);
    }

    /** @return array<string, mixed> */
    private function log(Import $import, string $mo, string $tanggal, string $shift, int $baris, StatusHit $status, ?PendingReason $alasan): array
    {
        $tgl = CarbonImmutable::parse($tanggal);

        return [
            'import_id' => $import->id, 'sheet_name' => '30', 'excel_row' => $baris, 'row_seq' => 0,
            'work_date' => $tgl->toDateString(), 'period_year' => (int) $tgl->year, 'period_month' => (int) $tgl->month,
            'iso_year' => (int) $tgl->isoWeekYear(), 'iso_week' => (int) $tgl->isoWeek(),
            'shift' => 'morning', 'mo_number' => $mo, 'duration_minutes' => 60, 'is_duration_valid' => true,
            'status_hit' => $status->value, 'pending_reason_hit' => $alasan?->value,
        ];
    }
}
