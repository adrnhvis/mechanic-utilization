<?php

namespace Tests\Feature\Api;

use App\Enums\AnalysisUnit;
use App\Enums\AnomalyCode;
use App\Enums\ImportStatus;
use App\Enums\RunStatus;
use App\Jobs\RunClusteringJob;
use App\Models\Anomaly;
use App\Models\ClusteringRun;
use App\Models\DailyWorkload;
use App\Models\Import;
use App\Models\User;
use App\Services\Metrics\MetricsService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * FEAT-11 bagian (d): isi endpoint baca sama dengan sumber web.
 */
class ApiReadEndpointsTest extends TestCase
{
    use RefreshDatabase;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->token = User::factory()->create()->createToken('test')->plainTextToken;
    }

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

    public function test_ac_11_8_dashboard_sama_dengan_metrics_service_dan_tanggal_string(): void
    {
        $res = $this->withToken($this->token)->getJson('/api/v1/dashboard?year=2026&month=11')->assertOk();

        $sumber = app(MetricsService::class)->forPeriod(2026, 11);

        $this->assertSame($sumber['utilization_bp'], $res->json('data.utilization_bp'));
        $this->assertSame($sumber['billed_minutes'], $res->json('data.billed_minutes'));
        $this->assertSame($sumber['period']['start']->toDateString(), $res->json('data.period.start'));
        $this->assertIsArray($res->json('data.per_shift'));
    }

    public function test_ac_11_9_dashboard_validasi_tahun_dan_bulan(): void
    {
        $this->withToken($this->token)->getJson('/api/v1/dashboard')->assertStatus(422)->assertJsonValidationErrors('year');
        $this->withToken($this->token)->getJson('/api/v1/dashboard?year=2026&month=13')->assertStatus(422)->assertJsonValidationErrors('month');
    }

    public function test_ac_11_10_daftar_dan_detail_run_dengan_profil_dan_rekomendasi(): void
    {
        $run = $this->runSelesai();

        $this->withToken($this->token)->getJson('/api/v1/clustering-runs')
            ->assertOk()
            ->assertJsonPath('data.0.id', $run->id)
            ->assertJsonPath('data.0.status.value', 'completed')
            ->assertJsonStructure(['data', 'links', 'meta' => ['current_page', 'total']]);

        $detail = $this->withToken($this->token)->getJson("/api/v1/clustering-runs/{$run->id}")->assertOk();

        $this->assertCount($run->selected_k, $detail->json('data.profiles'));
        $this->assertCount($run->selected_k, $detail->json('data.recommendations'));
        $this->assertNotEmpty($detail->json('data.k_scores'));
        $this->assertIsInt($detail->json('data.recommendations.0.mechanics_per_shift'));
        $this->assertArrayHasKey('label', $detail->json('data.recommendations.0.label'));
    }

    public function test_ac_11_11_hasil_run_berpaginasi_dan_run_tidak_ada_404(): void
    {
        $run = $this->runSelesai();

        $this->withToken($this->token)->getJson("/api/v1/clustering-runs/{$run->id}/results")
            ->assertOk()
            ->assertJsonPath('meta.total', $run->n_points)
            ->assertJsonStructure(['data' => [['period_start', 'label' => ['value', 'label'], 'is_outlier']]]);

        $this->withToken($this->token)->getJson('/api/v1/clustering-runs/999999')->assertNotFound();
    }

    public function test_ac_11_12_anomali_bisa_difilter_per_kode(): void
    {
        $import = Import::query()->create([
            'user_id' => User::factory()->create()->id, 'original_filename' => 'x.xlsx', 'stored_path' => 'x.xlsx',
            'file_hash' => str_repeat('h', 64), 'period_year' => 2026, 'period_month' => 11,
            'status' => ImportStatus::Completed, 'is_active' => true,
        ]);
        Anomaly::query()->create(['import_id' => $import->id, 'code' => AnomalyCode::UnknownShift->value, 'severity' => 'error', 'message' => 'a', 'sheet_name' => '07', 'excel_row' => 10, 'work_date' => '2026-11-07']);
        Anomaly::query()->create(['import_id' => $import->id, 'code' => AnomalyCode::HoursWithoutMo->value, 'severity' => 'warning', 'message' => 'b', 'sheet_name' => '08', 'excel_row' => 11, 'work_date' => '2026-11-08']);

        $this->withToken($this->token)->getJson('/api/v1/anomalies?code=UNKNOWN_SHIFT')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code.label', 'Shift Tidak Dikenal')
            ->assertJsonPath('data.0.severity.value', 'error');

        $this->withToken($this->token)->getJson('/api/v1/anomalies?code=NGAWUR')->assertStatus(422);
    }

    public function test_ac_11_13_settings_mengembalikan_asumsi_kontrak_integer(): void
    {
        $this->withToken($this->token)->getJson('/api/v1/settings')
            ->assertOk()
            ->assertJsonPath('data.weekly_fee_rupiah', 66_000_000)
            ->assertJsonPath('data.target_utilization_bp', 8000)
            ->assertJsonPath('data.day_basis.value', 'covered');
    }
}
