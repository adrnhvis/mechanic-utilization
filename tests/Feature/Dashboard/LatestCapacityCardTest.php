<?php

namespace Tests\Feature\Dashboard;

use App\Enums\AnalysisUnit;
use App\Enums\RunStatus;
use App\Filament\Widgets\LatestCapacityCard;
use App\Models\ClusteringRun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class LatestCapacityCardTest extends TestCase
{
    use RefreshDatabase;

    /** @param array<string, mixed> $tambahan */
    private function buatRun(RunStatus $status, array $tambahan = []): ClusteringRun
    {
        return ClusteringRun::query()->create(array_merge([
            'uuid' => (string) Str::uuid(),
            'user_id' => User::factory()->create()->id,
            'status' => $status,
            'unit' => AnalysisUnit::Daily,
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-30',
            'exclude_incomplete' => true,
            'requested_features' => ['active_mo_count'],
            'random_state' => 42,
            'n_init' => 10,
            'settings_snapshot' => ['mechanics_per_shift' => 2, 'minutes_per_shift' => 480, 'shifts_per_day' => 3],
        ], $tambahan));
    }

    public function test_kartu_menampilkan_run_selesai_terbaru_dengan_tautan_detail(): void
    {
        $this->actingAs(User::factory()->create());
        $lama = $this->buatRun(RunStatus::Completed, ['finished_at' => now()->subDay()]);
        $baru = $this->buatRun(RunStatus::Completed, ['finished_at' => now()]);
        $this->buatRun(RunStatus::Failed);

        Livewire::test(LatestCapacityCard::class)
            ->assertSee('Rekomendasi Kapasitas Terakhir')
            ->assertSee('Run #'.$baru->id)
            ->assertSee('Lihat detail')
            ->assertDontSee('Run #'.$lama->id);
    }

    public function test_kartu_menampilkan_ajakan_jika_belum_ada_run_selesai(): void
    {
        $this->actingAs(User::factory()->create());
        $this->buatRun(RunStatus::Queued);

        Livewire::test(LatestCapacityCard::class)
            ->assertSee('Belum ada analisis K-Means yang selesai.')
            ->assertSee('Buka K-Means Clustering');
    }
}
