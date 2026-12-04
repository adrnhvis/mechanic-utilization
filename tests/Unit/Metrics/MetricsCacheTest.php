<?php

namespace Tests\Unit\Metrics;

use App\Services\Metrics\MetricsCache;
use App\Services\Metrics\MetricsService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class MetricsCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_for_period_disimpan_di_cache_dengan_key_berversi(): void
    {
        Cache::flush();
        $service = app(MetricsService::class);

        $service->forPeriod(2026, 11);

        $this->assertTrue(Cache::has(MetricsCache::key('dashboard:2026:11')));
    }

    public function test_panggilan_kedua_mengambil_dari_cache(): void
    {
        Cache::flush();
        $service = app(MetricsService::class);
        $pertama = $service->forPeriod(2026, 11);

        // Hapus sumber data: jika hasil berasal dari cache, angkanya tetap sama.
        Cache::put(MetricsCache::key('dashboard:2026:11'), [
            'marker' => 'dari-cache',
            'period' => ['start' => '2026-11-01', 'end' => '2026-11-30', 'days' => 30, 'label' => 'X', 'year' => 2026, 'month' => 11, 'is_full_year' => false],
        ], 3600);

        $hasil = $service->forPeriod(2026, 11);

        $this->assertSame('dari-cache', $hasil['marker']);
        $this->assertSame('1 Nov', $hasil['period']['start']->format('j M'));
        $this->assertNotEmpty($pertama);
    }

    public function test_period_dari_cache_tetap_objek_carbon_yang_bisa_diformat(): void
    {
        Cache::flush();
        $service = app(MetricsService::class);

        $service->forPeriod(2026, 11);
        $dariCache = $service->forPeriod(2026, 11);

        $this->assertInstanceOf(CarbonImmutable::class, $dariCache['period']['start']);
        $this->assertSame('1 Nov', $dariCache['period']['start']->format('j M'));
        $this->assertSame('30 Nov', $dariCache['period']['end']->format('j M'));
    }

    public function test_bump_membuat_cache_lama_tidak_terpakai(): void
    {
        Cache::flush();
        $service = app(MetricsService::class);
        $service->forPeriod(2026, 11);
        $keyLama = MetricsCache::key('dashboard:2026:11');

        MetricsCache::bump();

        $this->assertNotSame($keyLama, MetricsCache::key('dashboard:2026:11'));
        $this->assertFalse(Cache::has(MetricsCache::key('dashboard:2026:11')));
    }
}
