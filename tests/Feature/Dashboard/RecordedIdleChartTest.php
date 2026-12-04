<?php

namespace Tests\Feature\Dashboard;

use App\Enums\ImportStatus;
use App\Filament\Widgets\RecordedIdleChart;
use App\Models\DailyWorkload;
use App\Models\Import;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\Settings\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecordedIdleChartTest extends TestCase
{
    use RefreshDatabase;

    public function test_recorded_dan_idle_sama_dengan_billed_dikurangi_recorded(): void
    {
        $import = $this->importAktif();

        // 2 hari covered, billed per hari 2.880 menit (48 jam) dari setting default → billed 96 jam. Recorded 24 jam.
        $this->hariCovered(2);
        WorkLog::query()->create($this->log($import, 1440));
        app(SettingsRepository::class)->current()->update(['day_basis' => 'covered']);

        $data = $this->dataChart();

        $this->assertSame([24.0, 72.0], $data['datasets'][0]['data'], 'Recorded 24 jam, idle 72 jam (billed 96 jam).');
        $this->assertSame(['Recorded (jam)', 'Idle (jam)'], $data['labels']);
    }

    public function test_recorded_melebihi_billed_idle_nol_dan_recorded_dipotong(): void
    {
        $import = $this->importAktif();

        // 1 hari covered: billed 48 jam. Recorded 50 jam (3.000 menit) → dipotong ke 48 jam, idle 0.
        $this->hariCovered(1);
        WorkLog::query()->create($this->log($import, 3000));
        app(SettingsRepository::class)->current()->update(['day_basis' => 'covered']);

        $data = $this->dataChart();

        $this->assertSame([48.0, 0.0], $data['datasets'][0]['data']);
    }

    private function dataChart(): array
    {
        $widget = new RecordedIdleChart;
        $widget->pageFilters = ['year' => 2026, 'month' => 11];

        return (fn (): array => $this->getData())->call($widget);
    }

    private function importAktif(): Import
    {
        return Import::query()->create([
            'user_id' => User::factory()->create()->id, 'original_filename' => 'r.xlsx', 'stored_path' => 'r.xlsx',
            'file_hash' => str_repeat('r', 64), 'period_year' => 2026, 'period_month' => 11,
            'status' => ImportStatus::Completed, 'is_active' => true,
        ]);
    }

    private function hariCovered(int $jumlah): void
    {
        for ($d = 1; $d <= $jumlah; $d++) {
            DailyWorkload::query()->create([
                'work_date' => sprintf('2026-11-%02d', $d), 'period_year' => 2026, 'period_month' => 11,
                'iso_year' => 2026, 'iso_week' => 44, 'has_data' => true, 'built_at' => now(),
            ]);
        }
    }

    /** @return array<string, mixed> */
    private function log(Import $import, int $menit): array
    {
        return [
            'import_id' => $import->id, 'sheet_name' => '01', 'excel_row' => 6, 'row_seq' => 0,
            'work_date' => '2026-11-01', 'period_year' => 2026, 'period_month' => 11, 'iso_year' => 2026, 'iso_week' => 44,
            'shift' => 'morning', 'mo_number' => 'MO1', 'duration_minutes' => $menit, 'is_duration_valid' => true,
        ];
    }
}
