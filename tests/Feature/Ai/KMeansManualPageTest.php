<?php

namespace Tests\Feature\Ai;

use App\Enums\AnalysisUnit;
use App\Enums\ClusteringEngine;
use App\Enums\RunStatus;
use App\Filament\Pages\KMeansManual;
use App\Jobs\RunClusteringJob;
use App\Models\ClusteringRun;
use App\Models\DailyWorkload;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class KMeansManualPageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Tiga pola hari yang berbeda agar fitur punya variasi.
     */
    private function hari(int $jumlah = 30): void
    {
        for ($d = 0; $d < $jumlah; $d++) {
            $tanggal = CarbonImmutable::create(2026, 11, 1)->addDays($d);
            $pola = $d % 3;

            DailyWorkload::query()->create([
                'work_date' => $tanggal->toDateString(),
                'period_year' => 2026, 'period_month' => 11, 'iso_year' => 2026, 'iso_week' => 44,
                'has_data' => true,
                'active_mo_count' => 4 + ($pola * 8) + ($d % 2),
                'vst_demand_minutes' => 800 + ($pola * 900) + ($d % 4) * 20,
                'backlog_pending_mo' => 1 + $pola,
                'waiting_travel_ratio_bp' => 900 + ($d % 3) * 100,
                'active_mechanic_count' => 3 + $pola,
                'vst_default_minutes' => 0, 'backlog_vst_minutes' => 0, 'is_censored' => false, 'built_at' => now(),
            ]);
        }
    }

    public function test_halaman_menampilkan_panduan_dan_empty_state(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(KMeansManual::class)
            ->assertOk()
            ->assertSee('mesin PHP')
            ->assertSee('Belum ada data beban harian');
    }

    public function test_perbandingan_k_tampil_setelah_dihitung(): void
    {
        $this->actingAs(User::factory()->create());
        $this->hari();

        $komponen = Livewire::test(KMeansManual::class)
            ->call('hitungPerbandingan')
            ->assertSet('perbandingan', fn (array $perbandingan): bool => count($perbandingan) === 4)
            ->assertSee('Silhouette')
            ->assertSee('Inersia');

        $this->assertNull($komponen->get('data.k_manual'));
    }

    public function test_run_dibuat_dengan_k_pilihan_pengguna(): void
    {
        Queue::fake();
        $this->actingAs(User::factory()->create());
        $this->hari();

        Livewire::test(KMeansManual::class)
            ->call('hitungPerbandingan')
            ->set('data.k_manual', 2)
            ->call('jalankan');

        $run = ClusteringRun::query()->latest('id')->firstOrFail();

        $this->assertSame(ClusteringEngine::Php, $run->engine);
        $this->assertSame(2, $run->requested_k);
        $this->assertSame(RunStatus::Queued, $run->status);
        Queue::assertPushed(RunClusteringJob::class, fn (RunClusteringJob $job): bool => $job->clusteringRunId === $run->id);
    }

    public function test_jalankan_ditolak_bila_belum_ada_perbandingan(): void
    {
        Queue::fake();
        $this->actingAs(User::factory()->create());
        $this->hari();

        Livewire::test(KMeansManual::class)
            ->call('jalankan');

        $this->assertSame(0, ClusteringRun::query()->count());
        Queue::assertNothingPushed();
    }

    public function test_run_antrean_lama_dan_arsip_python_tidak_memblokir_halaman(): void
    {
        $this->actingAs(User::factory()->create());
        $this->hari();

        $buatRun = fn (ClusteringEngine $engine, RunStatus $status, int $umurMenit): ClusteringRun => tap(ClusteringRun::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => User::factory()->create()->id,
            'status' => $status,
            'unit' => AnalysisUnit::Daily,
            'engine' => $engine,
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-30',
            'exclude_incomplete' => true,
            'requested_features' => ['active_mo_count', 'vst_demand_minutes', 'backlog_pending_mo', 'waiting_travel_ratio_bp', 'active_mechanic_count'],
            'requested_k' => 2,
            'random_state' => 42,
            'n_init' => 5,
            'settings_snapshot' => ['mechanics_per_shift' => 2, 'minutes_per_shift' => 480, 'shifts_per_day' => 3, 'target_utilization_bp' => 8000, 'default_vst_minutes' => 180],
        ]), function (ClusteringRun $run) use ($umurMenit): void {
            $run->forceFill(['created_at' => now()->subMinutes($umurMenit)])->save();
        });

        $buatRun(ClusteringEngine::Php, RunStatus::Queued, 30);
        $buatRun(ClusteringEngine::Python, RunStatus::Queued, 1);

        $komponen = Livewire::test(KMeansManual::class);
        $this->assertFalse($komponen->instance()->sedangBerjalan());

        $buatRun(ClusteringEngine::Php, RunStatus::Queued, 1);
        $this->assertTrue($komponen->instance()->sedangBerjalan());
    }

    public function test_job_mesin_php_menyimpan_k_manual(): void
    {
        $this->hari();
        $run = ClusteringRun::query()->create([
            'uuid' => 'uji-php-1',
            'user_id' => User::factory()->create()->id,
            'status' => RunStatus::Queued,
            'unit' => AnalysisUnit::Daily,
            'engine' => ClusteringEngine::Php,
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-30',
            'exclude_incomplete' => true,
            'requested_features' => ['active_mo_count', 'vst_demand_minutes', 'backlog_pending_mo', 'waiting_travel_ratio_bp', 'active_mechanic_count'],
            'requested_k' => 2,
            'random_state' => 42,
            'n_init' => 5,
            'settings_snapshot' => ['mechanics_per_shift' => 2, 'minutes_per_shift' => 480, 'shifts_per_day' => 3, 'target_utilization_bp' => 8000, 'default_vst_minutes' => 180],
        ]);

        RunClusteringJob::dispatchSync($run->id);

        $run->refresh();
        $this->assertSame(RunStatus::Completed, $run->status);
        $this->assertSame(2, $run->selected_k);
        $this->assertSame('manual', $run->selection_reason);
        $this->assertSame(2, $run->centroids()->count());
        $this->assertSame(30, $run->results()->count());
        $this->assertSame('2.0.0', $run->script_version);
        $this->assertSame(4, $run->kScores()->count());
    }
}
