<?php

namespace Tests\Unit\Metrics;

use App\Services\Metrics\MetricsCache;
use App\Services\Metrics\MetricsService;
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
        Cache::put(MetricsCache::key('dashboard:2026:11'), ['marker' => 'dari-cache'], 3600);

        $this->assertSame(['marker' => 'dari-cache'], $service->forPeriod(2026, 11));
        $this->assertNotEmpty($pertama);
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
