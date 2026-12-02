<?php

namespace Tests\Unit\Settings;

use App\Models\Setting;
use App\Services\Settings\SettingsRepository;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_membuat_baris_default_bila_belum_ada(): void
    {
        $setting = app(SettingsRepository::class)->current();

        $this->assertSame(1, Setting::query()->count());
        $this->assertSame(66_000_000, $setting->weekly_fee_rupiah);
        $this->assertSame(2, $setting->mechanics_per_shift);
        $this->assertSame(480, $setting->minutes_per_shift);
        $this->assertSame(3, $setting->shifts_per_day);
        $this->assertSame(7, $setting->days_per_week);
        $this->assertSame(180, $setting->default_vst_minutes);
        $this->assertSame(8000, $setting->target_utilization_bp);
        $this->assertSame('covered', $setting->day_basis->value);
    }

    public function test_seeder_idempoten_tetap_satu_baris(): void
    {
        $this->seed(SettingsSeeder::class);
        $this->seed(SettingsSeeder::class);

        $this->assertSame(1, Setting::query()->count());
    }

    public function test_perubahan_setting_menghapus_cache(): void
    {
        $repo = app(SettingsRepository::class);
        $repo->current();

        $setting = Setting::query()->findOrFail(1);
        $setting->update(['mechanics_per_shift' => 3]);

        $this->assertSame(3, $repo->current()->mechanics_per_shift);
    }
}
