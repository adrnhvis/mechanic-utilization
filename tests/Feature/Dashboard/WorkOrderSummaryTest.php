<?php

namespace Tests\Feature\Dashboard;

use App\Enums\ImportStatus;
use App\Enums\PendingReason;
use App\Enums\StatusHit;
use App\Filament\Widgets\WorkOrderSummary;
use App\Models\Import;
use App\Models\JobBlock;
use App\Models\Mechanic;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\Settings\SettingsRepository;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WorkOrderSummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_ringkasan_mo_menampilkan_total_selesai_pending_dan_rasio(): void
    {
        $this->actingAs(User::factory()->create());
        $import = Import::query()->create([
            'user_id' => User::factory()->create()->id, 'original_filename' => 'mo.xlsx', 'stored_path' => 'mo.xlsx',
            'file_hash' => str_repeat('w', 64), 'period_year' => 2026, 'period_month' => 11,
            'status' => ImportStatus::Completed, 'is_active' => true,
        ]);
        $mekanik = Mechanic::query()->create(['code' => 'MP', 'name' => 'MP', 'name_normalized' => 'mp', 'is_registered' => true]);

        // MO-A selesai, MO-B masih pending (Waiting Part) di akhir November.
        WorkLog::query()->create($this->log($import, 'MO-A', '2026-11-02', 120, StatusHit::Done, null));
        WorkLog::query()->create($this->log($import, 'MO-B', '2026-11-03', 60, StatusHit::Pending, PendingReason::WaitingPart));

        foreach (['MO-A' => '2026-11-02', 'MO-B' => '2026-11-03'] as $mo => $tanggal) {
            JobBlock::query()->create([
                'job_block_code' => "{$tanggal}|S1|MP|{$mo}|1", 'display_job_id' => "{$tanggal}|S1|MP|1", 'import_id' => $import->id,
                'work_date' => $tanggal, 'period_year' => 2026, 'period_month' => 11, 'shift' => 'morning',
                'mechanic_id' => $mekanik->id, 'mo_number' => $mo, 'seq' => 1, 'entry_count' => 1, 'total_minutes' => 60,
                'vst_excel_minutes' => null, 'vst_excel_count' => 0, 'exceeds_shift_limit' => false,
            ]);
        }

        app(SettingsRepository::class)->current()->update(['day_basis' => 'calendar']);

        Livewire::test(WorkOrderSummary::class, ['pageFilters' => ['year' => 2026, 'month' => 11]])
            ->assertSee('Penyelesaian MO')
            ->assertSee('Total MO dikerjakan')
            ->assertSee('MO selesai')
            ->assertSee('MO belum selesai')
            ->assertSee('Waiting Part 1');
    }

    /** @return array<string, mixed> */
    private function log(Import $import, string $mo, string $tanggal, int $durasi, StatusHit $status, ?PendingReason $alasan): array
    {
        $tgl = CarbonImmutable::parse($tanggal);

        return [
            'import_id' => $import->id, 'sheet_name' => '02', 'excel_row' => 6, 'row_seq' => 0,
            'work_date' => $tgl->toDateString(), 'period_year' => (int) $tgl->year, 'period_month' => (int) $tgl->month,
            'iso_year' => (int) $tgl->isoWeekYear(), 'iso_week' => (int) $tgl->isoWeek(),
            'shift' => 'morning', 'mo_number' => $mo, 'duration_minutes' => $durasi, 'is_duration_valid' => true,
            'status_hit' => $status->value, 'pending_reason_hit' => $alasan?->value,
        ];
    }
}
