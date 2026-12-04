<?php

namespace Tests\Feature\Ai;

use App\Enums\AiErrorCode;
use App\Enums\AnalysisUnit;
use App\Enums\RunStatus;
use App\Filament\Resources\ClusteringRuns\Pages\ViewClusteringRun;
use App\Jobs\RunClusteringJob;
use App\Models\ClusteringRun;
use App\Models\DailyWorkload;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ClusteringRunResourceTest extends TestCase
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

    public function test_ac_10_1_view_run_selesai_menampilkan_ringkasan_dan_profil(): void
    {
        $this->actingAs(User::factory()->create());
        $run = $this->runSelesai();

        Livewire::test(ViewClusteringRun::class, ['record' => $run->id])
            ->assertSee('Ringkasan')
            ->assertSee('Profil Cluster')
            ->assertSee('Estimasi deskriptif dari pola historis');
    }

    public function test_ac_10_7_run_gagal_menampilkan_pesan_galat_dan_menyembunyikan_hasil(): void
    {
        $this->actingAs(User::factory()->create());
        $run = ClusteringRun::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => User::factory()->create()->id,
            'status' => RunStatus::Failed,
            'unit' => AnalysisUnit::Daily,
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-30',
            'exclude_incomplete' => true,
            'requested_features' => ['active_mo_count', 'vst_demand_minutes'],
            'random_state' => 42,
            'n_init' => 10,
            'settings_snapshot' => ['mechanics_per_shift' => 2, 'minutes_per_shift' => 480, 'shifts_per_day' => 3, 'target_utilization_bp' => 8000, 'default_vst_minutes' => 180],
            'error_code' => AiErrorCode::InsufficientData,
            'error_message' => 'n_points=12 < min_points=20',
        ]);

        Livewire::test(ViewClusteringRun::class, ['record' => $run->id])
            ->assertSee('Run gagal')
            ->assertSee('Data tidak cukup untuk dianalisis')
            ->assertDontSee('Profil Cluster');
    }

    public function test_ac_10_3_run_weak_menampilkan_banner_kuning(): void
    {
        $this->actingAs(User::factory()->create());
        $run = $this->runSelesai();
        $run->update(['quality_flag' => 'weak', 'silhouette' => 0.18]);

        Livewire::test(ViewClusteringRun::class, ['record' => $run->id])
            ->assertSee('Struktur cluster lemah')
            ->assertSee('hasil hanya indikatif');
    }

    public function test_list_riwayat_menampilkan_run(): void
    {
        $this->actingAs(User::factory()->create());
        $this->runSelesai();

        $this->get('/admin/clustering-runs')->assertOk();
    }
}
