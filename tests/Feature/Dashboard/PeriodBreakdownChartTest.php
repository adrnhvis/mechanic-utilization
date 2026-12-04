<?php

namespace Tests\Feature\Dashboard;

use App\Enums\ImportStatus;
use App\Filament\Widgets\PeriodBreakdownChart;
use App\Models\DailyWorkload;
use App\Models\Import;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\Settings\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeriodBreakdownChartTest extends TestCase
{
    use RefreshDatabase;

    public function test_ac_08_8_grafik_periode_memuat_bar_utilisasi_dan_garis_target(): void
    {
        $this->actingAs(User::factory()->create());

        $import = Import::query()->create([
            'user_id' => User::factory()->create()->id, 'original_filename' => 's.xlsx', 'stored_path' => 's.xlsx',
            'file_hash' => str_repeat('p', 64), 'period_year' => 2026, 'period_month' => 11,
            'status' => ImportStatus::Completed, 'is_active' => true,
        ]);
        WorkLog::query()->create([
            'import_id' => $import->id, 'sheet_name' => '02', 'excel_row' => 6, 'row_seq' => 0,
            'work_date' => '2026-11-02', 'period_year' => 2026, 'period_month' => 11, 'iso_year' => 2026, 'iso_week' => 45,
            'shift' => 'morning', 'mo_number' => 'M0', 'duration_minutes' => 360, 'is_duration_valid' => true,
        ]);
        app(SettingsRepository::class)->current()->update(['day_basis' => 'calendar']);

        for ($d = 1; $d <= 30; $d++) {
            DailyWorkload::query()->create([
                'work_date' => sprintf('2026-11-%02d', $d), 'period_year' => 2026, 'period_month' => 11,
                'iso_year' => 2026, 'iso_week' => 44, 'has_data' => true, 'active_mo_count' => 5,
                'vst_demand_minutes' => 1000, 'backlog_pending_mo' => 0, 'waiting_travel_ratio_bp' => 1000,
                'active_mechanic_count' => 4, 'vst_default_minutes' => 0, 'backlog_vst_minutes' => 0,
                'is_censored' => false, 'built_at' => now(),
            ]);
        }

        $widget = new PeriodBreakdownChart;
        $widget->pageFilters = ['year' => 2026, 'month' => 11];
        $data = (fn (): array => $this->getData())->call($widget);

        $this->assertCount(2, $data['datasets']);
        $this->assertSame('Utilisasi (%)', $data['datasets'][0]['label']);
        $this->assertSame('line', $data['datasets'][1]['type']);
        $this->assertNotEmpty($data['labels'], 'Harus ada minimal satu periode.');
        $this->assertSame(80.0, $data['datasets'][1]['data'][0], 'Target default 8000 bp = 80%.');
        $this->assertCount(count($data['labels']), $data['datasets'][0]['data']);
    }
}
