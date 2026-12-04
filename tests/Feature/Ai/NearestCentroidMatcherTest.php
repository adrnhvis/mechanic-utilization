<?php

namespace Tests\Feature\Ai;

use App\Enums\AnalysisUnit;
use App\Enums\ClusterLabel;
use App\Enums\RunStatus;
use App\Jobs\RunClusteringJob;
use App\Models\ClusteringRun;
use App\Models\DailyWorkload;
use App\Models\User;
use App\Services\Ai\NearestCentroidMatcher;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class NearestCentroidMatcherTest extends TestCase
{
    use RefreshDatabase;

    private function runSelesai(): ClusteringRun
    {
        for ($d = 0; $d < 30; $d++) {
            DailyWorkload::query()->create([
                'work_date' => CarbonImmutable::create(2026, 11, 1)->addDays($d)->toDateString(),
                'period_year' => 2026, 'period_month' => 11, 'iso_year' => 2026, 'iso_week' => 44,
                'has_data' => true, 'active_mo_count' => 5 + $d % 4, 'vst_demand_minutes' => 1000 + $d * 50,
                'backlog_pending_mo' => $d % 3, 'waiting_travel_ratio_bp' => 1000, 'active_mechanic_count' => 4,
                'vst_default_minutes' => 0, 'backlog_vst_minutes' => 0, 'is_censored' => false, 'built_at' => now(),
            ]);
        }

        $run = ClusteringRun::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => User::factory()->create()->id,
            'status' => RunStatus::Queued,
            'unit' => AnalysisUnit::Daily,
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-30',
            'exclude_incomplete' => true,
            'requested_features' => ['active_mo_count', 'vst_demand_minutes', 'backlog_pending_mo', 'waiting_travel_ratio_bp', 'active_mechanic_count'],
            'random_state' => 42,
            'n_init' => 10,
            'settings_snapshot' => ['mechanics_per_shift' => 2, 'minutes_per_shift' => 480, 'shifts_per_day' => 3, 'target_utilization_bp' => 8000, 'default_vst_minutes' => 180],
        ]);

        RunClusteringJob::dispatchSync($run->id);

        return $run->refresh();
    }

    private function centroidPuncak(ClusteringRun $run)
    {
        return $run->centroids->first(fn ($c) => $c->label === ClusterLabel::Puncak);
    }

    public function test_ac_10_4_input_centroid_raw_puncak_menghasilkan_cluster_puncak_dengan_jarak_nol(): void
    {
        $run = $this->runSelesai();
        $puncak = $this->centroidPuncak($run);
        $fitur = array_combine($run->used_features, $puncak->centroid_raw);

        $hasil = app(NearestCentroidMatcher::class)->match($run, $fitur);

        $this->assertSame(ClusterLabel::Puncak, $hasil->label);
        $this->assertEqualsWithDelta(0.0, $hasil->jarak, 0.05);
    }

    public function test_ac_10_5_input_sangat_jauh_memberi_peringatan_di_luar_jangkauan(): void
    {
        $run = $this->runSelesai();

        $hasil = app(NearestCentroidMatcher::class)->match($run, [
            'vst_demand_minutes' => 30000,
            'active_mo_count' => 500,
            'backlog_pending_mo' => 200,
        ]);

        $this->assertTrue($hasil->diLuarJangkauan);
    }

    public function test_risiko_tinggi_untuk_cluster_puncak(): void
    {
        $run = $this->runSelesai();
        $puncak = $this->centroidPuncak($run);
        $fitur = array_combine($run->used_features, $puncak->centroid_raw);

        $hasil = app(NearestCentroidMatcher::class)->match($run, $fitur);

        $this->assertSame('Tinggi', $hasil->risiko);
    }
}
