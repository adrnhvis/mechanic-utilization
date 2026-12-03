<?php

namespace Tests\Unit\Metrics;

use App\Enums\DayBasis;
use App\Enums\ImportStatus;
use App\Models\DailyWorkload;
use App\Models\Import;
use App\Models\User;
use App\Services\Metrics\PeriodResolver;
use App\Services\Settings\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeriodResolverTest extends TestCase
{
    use RefreshDatabase;

    private function importAktif(int $bulan): void
    {
        Import::query()->create([
            'user_id' => User::factory()->create()->id, 'original_filename' => "b{$bulan}.xlsx", 'stored_path' => "b{$bulan}.xlsx",
            'file_hash' => str_repeat((string) $bulan, 64), 'period_year' => 2026, 'period_month' => $bulan,
            'status' => ImportStatus::Completed, 'is_active' => true,
        ]);
    }

    private function hariData(int $bulan, int $sampaiTanggal): void
    {
        for ($d = 1; $d <= $sampaiTanggal; $d++) {
            DailyWorkload::query()->create([
                'work_date' => sprintf('2026-%02d-%02d', $bulan, $d), 'period_year' => 2026, 'period_month' => $bulan,
                'iso_year' => 2026, 'iso_week' => 1, 'has_data' => true, 'built_at' => now(),
            ]);
        }
    }

    public function test_covered_november_30_hari_dari_data_sampai_30(): void
    {
        $this->importAktif(11);
        $this->hariData(11, 30);

        $p = (new PeriodResolver)->resolve(2026, 11);

        $this->assertSame(30, $p['days']);
    }

    public function test_calendar_november_30_hari_kalender(): void
    {
        app(SettingsRepository::class)->current()->update(['day_basis' => DayBasis::Calendar->value]);

        $p = (new PeriodResolver)->resolve(2026, 11);

        $this->assertSame(30, $p['days']);
    }

    public function test_bulan_tanpa_import_punya_nol_hari_covered(): void
    {
        $p = (new PeriodResolver)->resolve(2026, 12);

        $this->assertSame(0, $p['days']);
    }

    public function test_full_year_covered_jumlah_bulan_yang_diimport(): void
    {
        $this->importAktif(1);
        $this->hariData(1, 31);
        $this->importAktif(2);
        $this->hariData(2, 28);

        $p = (new PeriodResolver)->resolve(2026, null);

        $this->assertSame(59, $p['days'], 'Jan 31 + Feb 28 = 59 (bulan tanpa import tidak dihitung).');
        $this->assertTrue($p['is_full_year']);
    }
}
