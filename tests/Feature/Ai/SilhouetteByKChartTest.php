<?php

namespace Tests\Feature\Ai;

use App\Enums\AnalysisUnit;
use App\Enums\RunStatus;
use App\Filament\Widgets\SilhouetteByKChart;
use App\Models\ClusteringKScore;
use App\Models\ClusteringRun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SilhouetteByKChartTest extends TestCase
{
    use RefreshDatabase;

    public function test_ac_10_1_chart_silhouette_memuat_skor_per_k_dan_menandai_k_terpilih(): void
    {
        $run = ClusteringRun::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => User::factory()->create()->id,
            'status' => RunStatus::Completed,
            'unit' => AnalysisUnit::Daily,
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-30',
            'exclude_incomplete' => true,
            'requested_features' => ['active_mo_count', 'vst_demand_minutes'],
            'random_state' => 42,
            'n_init' => 10,
            'settings_snapshot' => ['mechanics_per_shift' => 2, 'minutes_per_shift' => 480, 'shifts_per_day' => 3, 'target_utilization_bp' => 8000, 'default_vst_minutes' => 180],
        ]);

        foreach ([[2, 0.48, false], [3, 0.57, true], [4, 0.56, false], [5, 0.41, false]] as [$k, $s, $pilih]) {
            ClusteringKScore::query()->create([
                'clustering_run_id' => $run->id, 'k' => $k, 'silhouette' => $s, 'inertia' => 10.0, 'is_selected' => $pilih,
            ]);
        }

        $widget = new SilhouetteByKChart;
        $widget->runId = $run->id;
        $data = (fn (): array => $this->getData())->call($widget);

        $this->assertSame(['2', '3', '4', '5'], $data['labels']);
        $this->assertSame([0.48, 0.57, 0.56, 0.41], $data['datasets'][0]['data']);
        $this->assertSame([3, 7, 3, 3], $data['datasets'][0]['pointRadius'], 'k terpilih (3) harus diperbesar.');
        $this->assertSame(0.25, $data['datasets'][1]['data'][0], 'Garis ambang 0,25.');
    }
}
