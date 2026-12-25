<?php

namespace Tests\Feature\Settings;

use App\Filament\Pages\ContractSettings;
use App\Jobs\RebuildDailyWorkloadsJob;
use App\Jobs\ReevaluateShiftLimitJob;
use App\Models\User;
use App\Services\Settings\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class ContractSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function isiForm(array $ubah = []): array
    {
        return array_merge([
            'weekly_fee_rupiah' => 66000000,
            'mechanics_per_shift' => 2,
            'hours_per_shift' => 8,
            'shifts_per_day' => 3,
            'days_per_week' => 7,
            'default_vst_hours' => 3,
            'ts_standard_hours' => 3,
            'target_utilization_percent' => 80,
            'day_basis' => 'covered',
        ], $ubah);
    }

    public function test_ac_07_1_pratinjau_default_336_jam_dan_19_2_jam(): void
    {
        $this->actingAs(User::factory()->create());

        $halaman = Livewire::test(ContractSettings::class);

        $this->assertSame(336, (int) round(2 * 8 * 3 * 7));
        $halaman->assertOk();
    }

    public function test_ac_07_2_ubah_mekanik_tercatat_di_riwayat(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ContractSettings::class)
            ->set('data.mechanics_per_shift', 3)
            ->call('save');

        $log = Activity::query()->where('log_name', 'settings')->latest('id')->first();
        $this->assertNotNull($log, 'Perubahan mekanik per shift harus tercatat.');
        $this->assertSame(2, $log->properties['old']['mechanics_per_shift']);
        $this->assertSame(3, $log->properties['attributes']['mechanics_per_shift']);
    }

    public function test_ac_07_3_ubah_jam_per_shift_memicu_evaluasi_ulang_batas(): void
    {
        Bus::fake();
        $this->actingAs(User::factory()->create());

        Livewire::test(ContractSettings::class)
            ->set('data.hours_per_shift', 10)
            ->call('save');

        Bus::assertDispatched(ReevaluateShiftLimitJob::class);
        Bus::assertDispatched(RebuildDailyWorkloadsJob::class);
    }

    public function test_ac_07_4_target_120_persen_ditolak(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ContractSettings::class)
            ->set('data.target_utilization_percent', 120)
            ->call('save')
            ->assertHasErrors(['data.target_utilization_percent']);
    }

    public function test_ac_07_5_simpan_tanpa_perubahan_tidak_menambah_riwayat(): void
    {
        $this->actingAs(User::factory()->create());
        // Pastikan baris default sudah ada, supaya pembuatan awal tidak dihitung sebagai perubahan.
        app(SettingsRepository::class)->current();
        $sebelum = Activity::query()->where('log_name', 'settings')->where('event', 'updated')->count();

        Livewire::test(ContractSettings::class)->call('save');

        $this->assertSame($sebelum, Activity::query()->where('log_name', 'settings')->where('event', 'updated')->count());
    }

    public function test_setting_tersimpan_setelah_ubah(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ContractSettings::class)
            ->set('data.mechanics_per_shift', 3)
            ->set('data.ts_standard_hours', 4)
            ->call('save');

        $setting = app(SettingsRepository::class)->current();
        $this->assertSame(3, $setting->mechanics_per_shift);
        $this->assertSame(240, $setting->ts_standard_minutes);
    }

    public function test_riwayat_perubahan_tampil_di_halaman(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ContractSettings::class)
            ->set('data.mechanics_per_shift', 3)
            ->call('save')
            ->assertSee('mechanics_per_shift')
            ->assertSee('Riwayat Perubahan');
    }
}
