<?php

namespace Tests\Feature\Dashboard;

use App\Enums\ImportStatus;
use App\Filament\Widgets\MonthlyTrendChart;
use App\Models\DailyWorkload;
use App\Models\Import;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\Settings\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonthlyTrendChartTest extends TestCase
{
    use RefreshDatabase;

    public function test_tren_bulanan_hanya_memuat_bulan_yang_punya_data(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $import = Import::query()->create([
            'user_id' => $user->id, 'original_filename' => 't.xlsx', 'stored_path' => 't.xlsx',
            'file_hash' => str_repeat('t', 64), 'period_year' => 2026, 'period_month' => 11,
            'status' => ImportStatus::Completed, 'is_active' => true,
        ]);

        // November: 7 hari covered, recorded 14.114 menit (utilisasi 70,0%).
        for ($d = 1; $d <= 7; $d++) {
            DailyWorkload::query()->create([
                'work_date' => sprintf('2026-11-%02d', $d), 'period_year' => 2026, 'period_month' => 11,
                'iso_year' => 2026, 'iso_week' => 44, 'has_data' => true, 'built_at' => now(),
            ]);
        }
        WorkLog::query()->create([
            'import_id' => $import->id, 'sheet_name' => '01', 'excel_row' => 6, 'row_seq' => 0,
            'work_date' => '2026-11-01', 'period_year' => 2026, 'period_month' => 11, 'iso_year' => 2026, 'iso_week' => 44,
            'shift' => 'morning', 'mo_number' => 'MO1', 'duration_minutes' => 14114, 'is_duration_valid' => true,
        ]);
        app(SettingsRepository::class)->current()->update(['day_basis' => 'covered']);

        $widget = new MonthlyTrendChart;
        $widget->pageFilters = ['year' => 2026, 'month' => null];

        $data = (fn (): array => $this->getData())->call($widget);

        $this->assertSame(['November'], $data['labels']);
        $this->assertSame([70.0], $data['datasets'][0]['data']);
    }
}
