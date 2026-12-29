<?php

namespace Tests\Feature\Dashboard;

use App\Enums\ImportStatus;
use App\Filament\Widgets\KpiOverview;
use App\Models\Import;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\Settings\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class KpiOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_kartu_utilisasi_dan_billed_sesuai_contoh_baku(): void
    {
        $this->actingAs(User::factory()->create());
        app(SettingsRepository::class)->current()->update(['day_basis' => 'calendar']);

        // Billed periode = 30 x 2 x 480 x 3 = 86.400 menit = 1.440 jam (contoh baku PRD §9.1).
        // Recorded periode diambil dari daily_workloads hari contoh: 60.480 menit = 1.008 jam -> 70,0%.
        $import = Import::query()->create([
            'user_id' => User::factory()->create()->id, 'original_filename' => 'k.xlsx', 'stored_path' => 'k.xlsx',
            'file_hash' => str_repeat('k', 64), 'period_year' => 2026, 'period_month' => 11,
            'status' => ImportStatus::Completed, 'is_active' => true,
        ]);
        // 60.480 menit recorded dalam satu log (sumber Recorded di MetricsService adalah work_logs).
        WorkLog::query()->create([
            'import_id' => $import->id, 'sheet_name' => '02', 'excel_row' => 6, 'row_seq' => 0,
            'work_date' => '2026-11-02', 'period_year' => 2026, 'period_month' => 11, 'iso_year' => 2026, 'iso_week' => 45,
            'shift' => 'morning', 'mo_number' => 'MO1', 'duration_minutes' => 60480, 'is_duration_valid' => true,
        ]);

        Livewire::test(KpiOverview::class, ['pageFilters' => ['year' => 2026, 'month' => 11]])
            ->assertSee('70,0%')
            ->assertSee('1.440,00 jam');
    }

    public function test_setiap_kartu_kpi_punya_tooltip_rumus(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(KpiOverview::class, ['pageFilters' => ['year' => 2026, 'month' => 11]])
            ->assertSee('Jam Kontrak')
            ->assertSee('Jam Kerja Tercatat')
            ->assertSee('Utilisasi')
            ->assertSee('Efisiensi')
            ->assertSeeHtml('title="Total jam kontrak (Billed) pada periode"')
            ->assertSeeHtml('title="Total jam kerja yang tercatat (Recorded)"')
            ->assertSeeHtml('title="Jam kerja tercatat ÷ jam kontrak"')
            ->assertSeeHtml('title="Jam standar ÷ jam aktual pekerjaan"')
            ->assertDontSee('Job Done')
            ->assertDontSee('Nilai Recorded');
    }
}
