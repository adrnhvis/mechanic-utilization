<?php

namespace Tests\Unit\Workload;

use App\Services\Workload\DailyWorkloadBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Tests\TestCase;

class DailyWorkloadBuilderTest extends TestCase
{
    private function blok(string $tanggal, string $mo, int $total, int $vst, string $sumber = 'excel', int $mekanik = 1): array
    {
        return [
            'work_date' => $tanggal,
            'mo_number' => $mo,
            'mechanic_id' => $mekanik,
            'total_minutes' => $total,
            'vst_eff_minutes' => $vst,
            'vst_source' => $sumber,
        ];
    }

    private function log(string $tanggal, int $menit, bool $travel = false, int $mekanik = 1, ?string $mo = '201961600101', ?string $status = null, ?string $alasan = null): array
    {
        return [
            'work_date' => $tanggal,
            'duration_minutes' => $menit,
            'is_waiting_travel' => $travel,
            'mechanic_id' => $mekanik,
            'mo_number' => $mo,
            'status_hit' => $status,
            'pending_reason_hit' => $alasan,
            'sheet_name' => '01',
            'excel_row' => 6,
            'start_at' => CarbonImmutable::parse($tanggal.' 08:00'),
            'shift' => 'morning',
        ];
    }

    public function test_hari_dengan_data_menghitung_utilisasi_dan_efisiensi_input(): void
    {
        // Billed harian = 2 mekanik x 480 menit x 3 shift = 2880 menit.
        // Recorded = 2490 menit, travel 300 menit. Rasio travel = 300 / 2490 = 0,12048 -> 1205 bp.
        // Utilisasi = 2490 / 2880 = 0,864583 -> 8646 bp.
        $hari = [CarbonImmutable::parse('2026-11-02')];
        $blocks = new Collection([$this->blok('2026-11-02', 'MO1', 1500, 1500, 'excel'), $this->blok('2026-11-02', 'MO2', 990, 990, 'excel')]);
        $logs = new Collection([
            $this->log('2026-11-02', 2190, false, 1, 'MO1'),
            $this->log('2026-11-02', 300, true, 2, 'MO2'),
        ]);

        $row = (new DailyWorkloadBuilder)->build($hari, $blocks, $logs, 480, 3, 2)[0];

        $this->assertTrue($row['has_data']);
        $this->assertSame(2490, $row['recorded_minutes']);
        $this->assertSame(2880, $row['billed_minutes']);
        $this->assertSame(1205, $row['waiting_travel_ratio_bp']);
        $this->assertSame(8646, $row['utilization_bp']);
        $this->assertSame(2, $row['active_mo_count']);
        $this->assertSame(2490, $row['vst_demand_minutes']);
    }

    public function test_hari_tanpa_data_has_data_false_dan_fitur_nol(): void
    {
        // AC-04-9: tanggal 20 Nov tanpa data.
        $row = (new DailyWorkloadBuilder)->build([CarbonImmutable::parse('2026-11-20')], new Collection, new Collection, 480, 3, 2)[0];

        $this->assertFalse($row['has_data']);
        $this->assertSame(0, $row['recorded_minutes']);
        $this->assertSame(0, $row['waiting_travel_ratio_bp'], 'Rasio nol bila recorded nol (tanpa pembagian nol).');
        $this->assertSame(0, $row['utilization_bp']);
    }

    public function test_is_censored_saat_utilisasi_di_atas_95_persen(): void
    {
        // Recorded 2800 dari billed 2880 = 9722 bp >= 9500.
        $logs = new Collection([$this->log('2026-11-02', 2800, false, 1, 'MO1')]);

        $row = (new DailyWorkloadBuilder)->build([CarbonImmutable::parse('2026-11-02')], new Collection, $logs, 480, 3, 2)[0];

        $this->assertTrue($row['is_censored']);
    }

    public function test_backlog_menghitung_mo_pending_dari_hari_sebelumnya(): void
    {
        // MO1 pending di 1 Nov (move job), tidak dikerjakan 2 Nov, VST 180 menit dari Default -> bobot 0,5 -> 90.
        $logs = new Collection([
            $this->log('2026-11-01', 60, false, 1, 'MO1', 'pending', 'move_job'),
        ]);
        $blocks = new Collection([$this->blok('2026-11-01', 'MO1', 60, 180, 'default')]);

        $row = (new DailyWorkloadBuilder)->build([CarbonImmutable::parse('2026-11-02')], $blocks, $logs, 480, 3, 2)[0];

        $this->assertSame(1, $row['backlog_pending_mo']);
        $this->assertSame(90, $row['backlog_vst_minutes']);
    }

    public function test_backlog_waiting_part_tidak_menambah_vst(): void
    {
        $logs = new Collection([
            $this->log('2026-11-01', 60, false, 1, 'MO1', 'pending', 'waiting_part'),
        ]);
        $blocks = new Collection([$this->blok('2026-11-01', 'MO1', 60, 180, 'excel')]);

        $row = (new DailyWorkloadBuilder)->build([CarbonImmutable::parse('2026-11-02')], $blocks, $logs, 480, 3, 2)[0];

        $this->assertSame(1, $row['backlog_pending_mo']);
        $this->assertSame(0, $row['backlog_vst_minutes'], 'Waiting part tidak ikut backlog VST.');
    }
}
