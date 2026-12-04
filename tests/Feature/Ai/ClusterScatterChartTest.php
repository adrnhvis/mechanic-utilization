<?php

namespace Tests\Feature\Ai;

use App\Enums\AnalysisUnit;
use App\Enums\RunStatus;
use App\Filament\Widgets\ClusterScatterChart;
use App\Jobs\RunClusteringJob;
use App\Models\ClusteringRun;
use App\Models\DailyWorkload;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ClusterScatterChartTest extends TestCase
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

    private function dataWidget(ClusteringRun $run, ?string $filter = null): array
    {
        $widget = new ClusterScatterChart;
        $widget->runId = $run->id;
        $widget->filter = $filter;

        return (fn (): array => $this->getData())->call($widget);
    }

    public function test_ac_10_1_scatter_memuat_satu_dataset_per_label_dan_centroid(): void
    {
        $run = $this->runSelesai();
        $data = $this->dataWidget($run);

        $labels = $run->centroids()->pluck('label')->map(fn ($l) => $l->label())->all();
        $namaDataset = array_column($data['datasets'], 'label');

        foreach ($labels as $nama) {
            $this->assertContains($nama, $namaDataset);
        }
        $this->assertSame('Centroid', end($data['datasets'])['label']);
        $this->assertSame(
            $run->n_points - $run->results()->where('is_outlier', true)->count(),
            array_sum(array_map(
                fn (array $d): int => str_ends_with($d['label'], '(outlier)') || $d['label'] === 'Centroid' ? 0 : count($d['data']),
                $data['datasets'],
            )),
        );
    }

    public function test_ac_10_1_sumbu_mengikuti_pilihan_pasangan_fitur(): void
    {
        $run = $this->runSelesai();
        $data = $this->dataWidget($run, '1-2');

        $centroid = $run->centroids()->orderBy('label_rank')->first();
        $hasil = $centroid->results()->where('is_outlier', false)->first();
        $titik = collect($data['datasets'])->firstWhere('label', $centroid->label->label())['data'][0];

        $this->assertSame($hasil->feature_values[1], $titik['x'], 'Sumbu X harus fitur indeks 1.');
        $this->assertSame($hasil->feature_values[2], $titik['y'], 'Sumbu Y harus fitur indeks 2.');
    }
}
