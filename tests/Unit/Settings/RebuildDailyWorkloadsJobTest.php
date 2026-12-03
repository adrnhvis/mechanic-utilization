<?php

namespace Tests\Unit\Settings;

use App\Jobs\RebuildDailyWorkloadsJob;
use App\Models\DailyWorkload;
use App\Services\Settings\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RebuildDailyWorkloadsJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_billed_dan_utilisasi_dihitung_ulang_setelah_kontrak_berubah(): void
    {
        DailyWorkload::query()->create([
            'work_date' => '2026-11-02', 'period_year' => 2026, 'period_month' => 11, 'iso_year' => 2026, 'iso_week' => 45,
            'has_data' => true, 'recorded_minutes' => 2490, 'billed_minutes' => 2880, 'utilization_bp' => 8646,
            'built_at' => now(),
        ]);

        // Kontrak awal: 2 mekanik x 480 x 3 = 2880. Ubah ke 3 mekanik: billed = 3 x 480 x 3 = 4320.
        $setting = app(SettingsRepository::class)->current();
        $setting->update(['mechanics_per_shift' => 3]);

        (new RebuildDailyWorkloadsJob)->handle(app(SettingsRepository::class));

        $baris = DailyWorkload::query()->whereDate('work_date', '2026-11-02')->firstOrFail();
        $this->assertSame(4320, $baris->billed_minutes);
        // 2490 / 4320 = 0,576388... -> 5764 bp
        $this->assertSame(5764, $baris->utilization_bp);
    }
}
