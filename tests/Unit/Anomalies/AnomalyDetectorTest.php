<?php

namespace Tests\Unit\Anomalies;

use App\Enums\AnomalyCode;
use App\Services\Anomalies\AnomalyDetector;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Tests\TestCase;

class AnomalyDetectorTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function log(int $mechanicId, int $menit, string $shift = 'morning', int $baris = 6, array $extra = []): array
    {
        return array_merge([
            'sheet_name' => '01',
            'excel_row' => $baris,
            'work_date' => CarbonImmutable::parse('2026-11-01'),
            'shift' => $shift,
            'shift_raw' => $shift,
            'mechanic_id' => $mechanicId,
            'mechanic_code' => 'MP',
            'mechanic_unknown' => false,
            'mechanic_raw' => 'MP',
            'mo_number' => '201961600101',
            'start_minute' => 420,
            'finish_minute' => 420 + $menit,
            'duration_minutes' => $menit,
            'duration_anomaly' => null,
        ], $extra);
    }

    public function test_ac_04_6_shift_570_menit_menghasilkan_satu_anomali_dan_tidak_dipotong(): void
    {
        $logs = new Collection([
            $this->log(1, 270, baris: 6),
            $this->log(1, 210, baris: 7),
            $this->log(1, 90, baris: 8),
        ]);

        $anomali = (new AnomalyDetector)->shiftLimit($logs, 480);

        $this->assertCount(1, $anomali);
        $this->assertSame(AnomalyCode::ExceedsMaxShiftHours->value, $anomali[0]['code']);
        $this->assertSame(90, $anomali[0]['context']['excess_minutes']);
        $this->assertSame(570, $anomali[0]['context']['actual_minutes'], 'Jam tidak boleh dipotong.');
        $this->assertCount(3, $anomali[0]['context']['row_keys'], 'Semua baris kombinasi ikut tercatat.');
    }

    public function test_ac_04_7_tepat_480_menit_tidak_menghasilkan_anomali(): void
    {
        $logs = new Collection([$this->log(1, 480)]);

        $this->assertSame([], (new AnomalyDetector)->shiftLimit($logs, 480));
    }

    public function test_ac_04_8_mekanik_tidak_dikenal_menjadi_satu_anomali_dengan_jumlah_baris(): void
    {
        $logs = new Collection;
        for ($i = 0; $i < 15; $i++) {
            $logs->push($this->log(9, 60, baris: 10 + $i, extra: [
                'mechanic_unknown' => true,
                'mechanic_raw' => 'XYZ',
                'mechanic_code' => 'XYZ',
            ]));
        }

        $anomali = (new AnomalyDetector)->detect($logs, 480);
        $unknown = array_values(array_filter($anomali, fn (array $a): bool => $a['code'] === AnomalyCode::UnknownMechanic->value));

        $this->assertCount(1, $unknown);
        $this->assertSame(15, $unknown[0]['context']['occurrences']);
        $this->assertCount(15, $unknown[0]['context']['rows']);
    }

    public function test_hours_without_mo_dan_negative_duration(): void
    {
        $logs = new Collection([
            $this->log(1, 60, extra: ['mo_number' => null]),
            $this->log(1, 0, baris: 7, extra: ['duration_anomaly' => 'NEGATIVE_DURATION']),
        ]);

        $kode = array_column((new AnomalyDetector)->detect($logs, 480), 'code');

        $this->assertContains(AnomalyCode::HoursWithoutMo->value, $kode);
        $this->assertContains(AnomalyCode::NegativeDuration->value, $kode);
    }

    public function test_missing_start_or_finish(): void
    {
        $logs = new Collection([$this->log(1, 60, extra: ['finish_minute' => null, 'duration_minutes' => 0])]);

        $kode = array_column((new AnomalyDetector)->detect($logs, 480), 'code');

        $this->assertContains(AnomalyCode::MissingStartOrFinish->value, $kode);
    }

    public function test_header_not_found_dicatat_dengan_daftar_kolom_hilang(): void
    {
        $anomali = (new AnomalyDetector)->detect(new Collection, 480, [['sheet' => '05', 'missing' => ['finish']]]);

        $this->assertSame(AnomalyCode::HeaderNotFound->value, $anomali[0]['code']);
        $this->assertSame(['finish'], $anomali[0]['context']['missing']);
    }
}
