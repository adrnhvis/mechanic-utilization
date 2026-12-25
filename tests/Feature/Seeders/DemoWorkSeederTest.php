<?php

namespace Tests\Feature\Seeders;

use App\Enums\AnalysisUnit;
use App\Enums\ClusteringEngine;
use App\Enums\ImportSource;
use App\Enums\RunStatus;
use App\Enums\WorkOrderStatus;
use App\Jobs\RunClusteringJob;
use App\Models\ClusteringRun;
use App\Models\DailyWorkload;
use App\Models\Import;
use App\Models\JobBlock;
use App\Models\User;
use App\Models\WorkLog;
use App\Models\WorkOrder;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoWorkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DemoWorkSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_membuat_tiga_periode_dan_k_means_berhasil_dijalankan(): void
    {
        $this->seed(DemoWorkSeeder::class);

        $imports = Import::query()->where('is_active', true)->get();

        $this->assertCount(3, $imports);
        $this->assertSame(['2026-09', '2026-10', '2026-11'], $imports->map(
            fn (Import $import): string => sprintf('%04d-%02d', $import->period_year, $import->period_month),
        )->sort()->values()->all());
        $this->assertTrue($imports->every(fn (Import $import): bool => $import->source === ImportSource::Excel));
        $this->assertTrue($imports->every(fn (Import $import): bool => str_starts_with($import->original_filename, DemoWorkSeeder::PREFIX_FILE)));

        $this->assertGreaterThan(400, WorkLog::query()->count());
        $this->assertGreaterThan(0, JobBlock::query()->count());
        $this->assertGreaterThan(0, WorkOrder::query()->where('current_status', WorkOrderStatus::Done->value)->count());
        $this->assertGreaterThan(0, WorkOrder::query()->where('current_status', WorkOrderStatus::Pending->value)->count());
        $this->assertGreaterThan(0, WorkLog::query()->where('job_category', 'like', '%troubleshoot%')->count());

        $this->assertGreaterThanOrEqual(60, DailyWorkload::query()->where('has_data', true)->count());

        foreach (['active_mo_count', 'vst_demand_minutes', 'backlog_pending_mo', 'waiting_travel_ratio_bp', 'active_mechanic_count'] as $kolom) {
            $this->assertGreaterThan(
                1,
                DailyWorkload::query()->distinct()->pluck($kolom)->count(),
                "Fitur {$kolom} harus bervariasi agar K-Means bermakna.",
            );
        }

        $run = ClusteringRun::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => User::query()->firstOrFail()->id,
            'status' => RunStatus::Queued,
            'unit' => AnalysisUnit::Daily,
            'engine' => ClusteringEngine::Php,
            'date_from' => '2026-09-01',
            'date_to' => '2026-11-30',
            'exclude_incomplete' => true,
            'requested_features' => ['active_mo_count', 'vst_demand_minutes', 'backlog_pending_mo', 'waiting_travel_ratio_bp', 'active_mechanic_count'],
            'requested_k' => 3,
            'random_state' => 42,
            'n_init' => 5,
            'settings_snapshot' => ['mechanics_per_shift' => 2, 'minutes_per_shift' => 480, 'shifts_per_day' => 3, 'target_utilization_bp' => 8000, 'default_vst_minutes' => 180],
        ]);

        RunClusteringJob::dispatchSync($run->id);

        $run->refresh();
        $this->assertSame(RunStatus::Completed, $run->status);
        $this->assertSame(3, $run->selected_k);
        $this->assertGreaterThan(0, $run->results()->count());
    }

    public function test_seeder_idempoten_tidak_menggandakan_data(): void
    {
        $this->seed(DemoWorkSeeder::class);

        $jumlahImport = Import::query()->count();
        $jumlahLog = WorkLog::query()->count();
        $jumlahBlok = JobBlock::query()->count();
        $jumlahWorkload = DailyWorkload::query()->count();

        $this->seed(DemoWorkSeeder::class);

        $this->assertSame($jumlahImport, Import::query()->count());
        $this->assertSame($jumlahLog, WorkLog::query()->count());
        $this->assertSame($jumlahBlok, JobBlock::query()->count());
        $this->assertSame($jumlahWorkload, DailyWorkload::query()->count());
    }

    public function test_seeder_melewati_periode_yang_sudah_punya_import_aktif(): void
    {
        $user = User::factory()->create();

        $importAsli = Import::query()->create([
            'user_id' => $user->id,
            'original_filename' => 'daily-report-2026-10.xlsx',
            'stored_path' => 'imports/2026/10/daily.xlsx',
            'file_hash' => str_repeat('a', 64),
            'period_year' => 2026,
            'period_month' => 10,
            'status' => 'completed',
            'is_active' => true,
        ]);

        $this->seed(DemoWorkSeeder::class);

        $this->assertTrue($importAsli->refresh()->is_active);
        $this->assertFalse(Import::query()
            ->where('period_year', 2026)
            ->where('period_month', 10)
            ->where('original_filename', DemoWorkSeeder::PREFIX_FILE.'2026-10.xlsx')
            ->exists());

        $this->assertSame(2, Import::query()
            ->where('original_filename', 'like', DemoWorkSeeder::PREFIX_FILE.'%')
            ->where('is_active', true)
            ->count());

        $this->assertSame(0, DailyWorkload::query()->where('period_month', 10)->where('period_year', 2026)->count());
        $this->assertGreaterThan(0, DailyWorkload::query()->where('period_year', 2026)->whereIn('period_month', [9, 11])->count());
    }

    public function test_seeder_menghasilkan_hari_kerja_awal_bulan_pertama(): void
    {
        $this->seed(DemoWorkSeeder::class);

        $this->assertTrue(CarbonImmutable::parse(
            DailyWorkload::query()->where('period_year', 2026)->where('period_month', 9)->min('work_date'),
        )->isSameDay(CarbonImmutable::create(2026, 9, 1)));
    }
}
