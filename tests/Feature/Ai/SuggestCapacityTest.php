<?php

namespace Tests\Feature\Ai;

use App\Enums\AnalysisUnit;
use App\Enums\ClusterLabel;
use App\Enums\RunStatus;
use App\Filament\Resources\ClusteringRuns\Pages\ViewClusteringRun;
use App\Jobs\RunClusteringJob;
use App\Models\ClusteringRun;
use App\Models\DailyWorkload;
use App\Models\User;
use App\Services\Ai\CapacitySuggestionInput;
use App\Services\Ai\NearestCentroidMatcher;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class SuggestCapacityTest extends TestCase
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

    public function test_ac_10_4_input_sama_dengan_centroid_puncak_memilih_puncak_dengan_jarak_nol(): void
    {
        $run = $this->runSelesai();
        $puncak = $run->centroids()->where('label', ClusterLabel::Puncak->value)->firstOrFail();

        $fitur = [];
        foreach ($run->used_features as $i => $nama) {
            $fitur[$nama] = (float) $puncak->centroid_raw[$i];
        }

        $saran = app(NearestCentroidMatcher::class)->match($run, $fitur, app(CapacitySuggestionInput::class)->medianAnggota($run));

        $this->assertSame(ClusterLabel::Puncak, $saran->label);
        $this->assertEqualsWithDelta(0.0, $saran->jarak, 0.001);
        $this->assertSame('Tinggi', $saran->risiko);
    }

    public function test_ac_10_5_input_sangat_jauh_menandai_di_luar_jangkauan(): void
    {
        $run = $this->runSelesai();

        $saran = app(NearestCentroidMatcher::class)->match(
            $run,
            app(CapacitySuggestionInput::class)->dariInputManual($run, 15, 500.0, 11),
            app(CapacitySuggestionInput::class)->medianAnggota($run),
        );

        $this->assertTrue($saran->diLuarJangkauan, 'Input VST 500 jam harus ditandai di luar jangkauan.');
    }

    public function test_ac_10_6_jalankan_ulang_membuat_run_baru_dengan_parameter_sama(): void
    {
        $this->actingAs(User::factory()->create());

        $asal = $this->runSelesai();
        $this->assertSame(RunStatus::Completed, $asal->status, 'Run asal harus selesai: '.$asal->error_message);
        Queue::fake();

        Livewire::test(ViewClusteringRun::class, ['record' => $asal->id])
            ->callAction('jalankanUlang')
            ->assertHasNoActionErrors();

        $baru = ClusteringRun::query()->where('id', '!=', $asal->id)->latest('id')->firstOrFail();

        $this->assertSame(RunStatus::Queued, $baru->status);
        $this->assertSame($asal->requested_features, $baru->requested_features);
        $this->assertSame($asal->settings_snapshot, $baru->settings_snapshot);
        $this->assertSame($asal->random_state, $baru->random_state);
        $this->assertSame($asal->date_from->toDateString(), $baru->date_from->toDateString());
        $this->assertSame($asal->date_to->toDateString(), $baru->date_to->toDateString());
        Queue::assertPushed(RunClusteringJob::class, fn (RunClusteringJob $job): bool => $job->clusteringRunId === $baru->id);
    }

    public function test_ac_10_6_jalankan_ulang_nonaktif_saat_ada_run_berjalan(): void
    {
        $this->actingAs(User::factory()->create());
        $asal = $this->runSelesai();

        ClusteringRun::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => User::factory()->create()->id,
            'status' => RunStatus::Running,
            'unit' => AnalysisUnit::Daily,
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-30',
            'exclude_incomplete' => true,
            'requested_features' => $asal->requested_features,
            'random_state' => 42,
            'n_init' => 10,
            'settings_snapshot' => $asal->settings_snapshot,
        ]);

        Livewire::test(ViewClusteringRun::class, ['record' => $asal->id])
            ->assertActionDisabled('jalankanUlang');
    }

    public function test_rentang_tanpa_data_mengembalikan_null(): void
    {
        $this->assertNull(app(CapacitySuggestionInput::class)->dariRentang(
            CarbonImmutable::create(2020, 1, 1),
            CarbonImmutable::create(2020, 1, 31),
        ));
    }
}
