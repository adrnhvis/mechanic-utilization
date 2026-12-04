<?php

namespace Tests\Feature\Ai;

use App\Enums\AnalysisUnit;
use App\Enums\RunStatus;
use App\Filament\Pages\KMeansClustering;
use App\Models\ClusteringRun;
use App\Models\DailyWorkload;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class KMeansPageTest extends TestCase
{
    use RefreshDatabase;

    private function hari(int $jumlah): void
    {
        for ($d = 0; $d < $jumlah; $d++) {
            $tanggal = CarbonImmutable::create(2026, 11, 1)->addDays($d);
            DailyWorkload::query()->create([
                'work_date' => $tanggal->toDateString(),
                'period_year' => 2026, 'period_month' => 11, 'iso_year' => 2026, 'iso_week' => 44,
                'has_data' => true, 'active_mo_count' => 5, 'vst_demand_minutes' => 1000,
                'backlog_pending_mo' => 1, 'waiting_travel_ratio_bp' => 1000, 'active_mechanic_count' => 4,
                'vst_default_minutes' => 0, 'backlog_vst_minutes' => 0, 'is_censored' => false, 'built_at' => now(),
            ]);
        }
    }

    private function runStatus(RunStatus $status): void
    {
        ClusteringRun::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => User::factory()->create()->id,
            'status' => $status,
            'unit' => AnalysisUnit::Daily,
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-30',
            'exclude_incomplete' => true,
            'requested_features' => ['active_mo_count', 'vst_demand_minutes'],
            'random_state' => 42,
            'n_init' => 10,
            'settings_snapshot' => ['mechanics_per_shift' => 2, 'minutes_per_shift' => 480, 'shifts_per_day' => 3, 'target_utilization_bp' => 8000, 'default_vst_minutes' => 180],
        ]);
    }

    public function test_halaman_menampilkan_banner_klaim_dan_tanpa_data_menampilkan_empty_state(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(KMeansClustering::class)
            ->assertSee('Estimasi deskriptif dari pola historis')
            ->assertSee('Belum ada data beban harian');
    }

    public function test_ac_09_9_run_antri_menonaktifkan_tombol_jalankan(): void
    {
        $this->actingAs(User::factory()->create());
        $this->hari(30);
        $this->runStatus(RunStatus::Queued);

        $component = Livewire::test(KMeansClustering::class);

        $this->assertTrue($component->instance()->sedangBerjalan());
        $this->assertTrue((fn (): bool => $this->tombolNonaktif())->call($component->instance()));
    }

    public function test_tanpa_run_berjalan_tombol_aktif_dengan_data_cukup(): void
    {
        $this->actingAs(User::factory()->create());
        $this->hari(30);

        $component = Livewire::test(KMeansClustering::class);

        $this->assertFalse($component->instance()->sedangBerjalan());
        $this->assertFalse((fn (): bool => $this->tombolNonaktif())->call($component->instance()));
    }

    public function test_titik_kurang_dari_minimum_ditandai(): void
    {
        $this->actingAs(User::factory()->create());
        $this->hari(12);

        Livewire::test(KMeansClustering::class)
            ->assertSee('kurang dari minimal 20');
    }
}
