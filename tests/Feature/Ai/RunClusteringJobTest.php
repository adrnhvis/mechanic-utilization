<?php

namespace Tests\Feature\Ai;

use App\Enums\AiErrorCode;
use App\Enums\AnalysisUnit;
use App\Enums\ClusteringEngine;
use App\Enums\RunStatus;
use App\Jobs\RunClusteringJob;
use App\Models\ClusteringRun;
use App\Models\DailyWorkload;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RunClusteringJobTest extends TestCase
{
    use RefreshDatabase;

    private function hari(int $jumlah): void
    {
        for ($d = 0; $d < $jumlah; $d++) {
            $tanggal = CarbonImmutable::create(2026, 11, 1)->addDays($d);
            DailyWorkload::query()->create([
                'work_date' => $tanggal->toDateString(),
                'period_year' => 2026, 'period_month' => 11, 'iso_year' => 2026, 'iso_week' => 44,
                'has_data' => true, 'active_mo_count' => 5 + $d % 4, 'vst_demand_minutes' => 1000 + $d * 50,
                'backlog_pending_mo' => $d % 3, 'waiting_travel_ratio_bp' => 1000, 'active_mechanic_count' => 4,
                'vst_default_minutes' => 0, 'backlog_vst_minutes' => 0, 'is_censored' => false, 'built_at' => now(),
            ]);
        }
    }

    private function buatRun(string $tanggalAwal = '2026-11-01', string $tanggalAkhir = '2026-11-30', int $k = 3): ClusteringRun
    {
        return ClusteringRun::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => User::factory()->create()->id,
            'status' => RunStatus::Queued,
            'unit' => AnalysisUnit::Daily,
            'engine' => ClusteringEngine::Php,
            'date_from' => $tanggalAwal,
            'date_to' => $tanggalAkhir,
            'exclude_incomplete' => true,
            'requested_features' => ['active_mo_count', 'vst_demand_minutes', 'backlog_pending_mo', 'waiting_travel_ratio_bp', 'active_mechanic_count'],
            'requested_k' => $k,
            'random_state' => 42,
            'n_init' => 10,
            'settings_snapshot' => ['mechanics_per_shift' => 2, 'minutes_per_shift' => 480, 'shifts_per_day' => 3, 'target_utilization_bp' => 8000, 'default_vst_minutes' => 180],
        ]);
    }

    public function test_ac_09_2_run_php_selesai_dengan_tiga_centroid_berlabel(): void
    {
        $this->hari(30);
        $run = $this->buatRun(k: 3);

        RunClusteringJob::dispatchSync($run->id);

        $run->refresh();
        $this->assertSame(RunStatus::Completed, $run->status);
        $this->assertSame(3, $run->selected_k);
        $this->assertSame('manual', $run->selection_reason);
        $this->assertCount(3, $run->centroids);
        $this->assertCount(30, $run->results);
        $this->assertSame(['Ringan', 'Normal', 'Puncak'], $run->centroids->sortBy('label_rank')->map(fn ($c) => $c->label->label())->values()->all());
    }

    public function test_ac_09_1_data_kurang_menghasilkan_run_gagal_insufficient_data(): void
    {
        $this->hari(12);
        $run = $this->buatRun();

        RunClusteringJob::dispatchSync($run->id);

        $run->refresh();
        $this->assertSame(RunStatus::Failed, $run->status);
        $this->assertSame(AiErrorCode::InsufficientData, $run->error_code);
        $this->assertSame(0, $run->results()->count());
    }

    public function test_run_arsip_python_ditolak_tanpa_diproses_mesin_php(): void
    {
        $this->hari(30);
        $run = $this->buatRun();
        $run->forceFill(['engine' => ClusteringEngine::Python])->save();

        RunClusteringJob::dispatchSync($run->id);

        $run->refresh();
        $this->assertSame(RunStatus::Failed, $run->status);
        $this->assertSame(AiErrorCode::InvalidInput, $run->error_code);
        $this->assertStringContainsString('Python', (string) $run->error_message);
        $this->assertSame(0, $run->results()->count());
        $this->assertNotNull($run->duration_ms);
    }
}
