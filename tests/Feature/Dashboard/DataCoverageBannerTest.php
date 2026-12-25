<?php

namespace Tests\Feature\Dashboard;

use App\Enums\ImportStatus;
use App\Filament\Widgets\DataCoverageBanner;
use App\Models\DailyWorkload;
use App\Models\Import;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DataCoverageBannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_banner_full_year_covered_menampilkan_rentang_data_sebenarnya(): void
    {
        $this->actingAs(User::factory()->create());
        $userId = User::factory()->create()->id;

        foreach ([9 => 30, 10 => 31, 11 => 30] as $bulan => $jumlahHari) {
            Import::query()->create([
                'user_id' => $userId, 'original_filename' => "b{$bulan}.xlsx", 'stored_path' => "b{$bulan}.xlsx",
                'file_hash' => str_repeat((string) $bulan, 64), 'period_year' => 2026, 'period_month' => $bulan,
                'status' => ImportStatus::Completed, 'is_active' => true,
            ]);

            for ($d = 1; $d <= $jumlahHari; $d++) {
                $tanggal = sprintf('2026-%02d-%02d', $bulan, $d);
                $tanpaCatatan = in_array($tanggal, ['2026-09-13', '2026-09-20', '2026-10-13', '2026-10-20', '2026-11-13', '2026-11-20'], true);

                DailyWorkload::query()->create([
                    'work_date' => $tanggal, 'period_year' => 2026, 'period_month' => $bulan,
                    'iso_year' => 2026, 'iso_week' => 44, 'has_data' => ! $tanpaCatatan, 'built_at' => now(),
                ]);
            }
        }

        Livewire::test(DataCoverageBanner::class, ['pageFilters' => ['year' => 2026, 'month' => '']])
            ->assertSee('Basis Covered')
            ->assertSee('91 hari')
            ->assertSee('data 1 Sep–30 Nov')
            ->assertSee('Data tidak lengkap: 6 hari tanpa catatan')
            ->assertDontSee('1 Apr');
    }

    public function test_banner_menampilkan_basis_dan_hari_tanpa_catatan(): void
    {
        $this->actingAs(User::factory()->create());
        Import::query()->create([
            'user_id' => User::factory()->create()->id, 'original_filename' => 'b.xlsx', 'stored_path' => 'b.xlsx',
            'file_hash' => str_repeat('b', 64), 'period_year' => 2026, 'period_month' => 11,
            'status' => ImportStatus::Completed, 'is_active' => true,
        ]);
        // 30 hari covered; tanggal 20 tanpa catatan.
        for ($d = 1; $d <= 30; $d++) {
            DailyWorkload::query()->create([
                'work_date' => sprintf('2026-11-%02d', $d), 'period_year' => 2026, 'period_month' => 11,
                'iso_year' => 2026, 'iso_week' => 44, 'has_data' => $d !== 20, 'built_at' => now(),
            ]);
        }

        Livewire::test(DataCoverageBanner::class, ['pageFilters' => ['year' => 2026, 'month' => 11]])
            ->assertSee('Basis Covered')
            ->assertSee('Data tidak lengkap: 1 hari tanpa catatan (20 Nov)');
    }
}
