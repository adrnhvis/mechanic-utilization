<?php

namespace App\Services\Synthetic;

use App\Enums\DayPattern;
use Carbon\CarbonImmutable;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Membangkitkan Daily Report sintetis (PRD FEAT-02).
 * Deterministik: seed yang sama menghasilkan isi sel yang sama.
 */
final class DailyReportGenerator
{
    /** @var list<array{code: string, name: string}> */
    public const MECHANICS = [
        ['code' => 'MP', 'name' => 'Mulani P Manullang'],
        ['code' => 'AR', 'name' => 'Andi Rahman'],
        ['code' => 'BS', 'name' => 'Budi Santoso'],
        ['code' => 'DW', 'name' => 'Dedi Wijaya'],
        ['code' => 'FH', 'name' => 'Fajar Hidayat'],
        ['code' => 'RS', 'name' => 'Rizki Saputra'],
    ];

    /** @var list<string> */
    private const HEADERS = [
        'No.', 'Date', 'Shift', 'Mechanic', 'Unit Number', 'MO Number', 'Function Group',
        'Description', 'Job Category', 'VST', 'Start', 'Finish', 'Mech. Avl. (hrs)', 'Remarks',
    ];

    /** @var list<string> */
    private const SHIFTS = ['S1', 'S2', 'S3'];

    /** @var list<string> */
    private const DONE_TEXT = ['Test run OK', 'Job completed', 'Unit READY for operation'];

    /** @var list<string> */
    private const PENDING_TEXT = ['Hand over job to night shift', 'Moved to workshop bay 2', 'Waiting part; move job to RTP0174'];

    private const MO_PREFIX = '2019616';

    private const BULAN = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    /**
     * @return array{path: string, sheets: int, rows: int, patterns: array<string, int>, dirty_cases: list<string>}
     */
    public function generate(int $year, int $month, int $seed, bool $dirty, string $outPath): array
    {
        $rng = new Randomizer(new Mt19937($seed));
        $spreadsheet = new Spreadsheet;
        $spreadsheet->removeSheetByIndex(0);

        $this->buildMechanicSheet($spreadsheet);

        $start = CarbonImmutable::create($year, $month, 1);
        $daysInMonth = $start->daysInMonth;
        $patternCounts = [];
        $rowCount = 0;
        $dirtyCases = [];

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = $start->day($day);
            $pattern = $this->patternFor($rng);
            $patternCounts[$pattern->value] = ($patternCounts[$pattern->value] ?? 0) + 1;

            $sheetName = str_pad((string) $day, 2, '0', STR_PAD_LEFT);
            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle($sheetName);
            $sheet->setCellValue('A3', 'DAILY REPORT '.$this->titleDate($date));

            $headerRow = ($dirty && $day % 4 === 0) ? 7 : 5;
            if ($dirty && $headerRow === 7) {
                $dirtyCases[] = "Sheet {$sheetName}: header di baris 7 (kasus 1)";
            }

            if ($dirty && $day === 20) {
                // Kasus 14: sheet kosong, hanya header, tanpa data.
                $this->writeHeader($sheet, $headerRow);
                $dirtyCases[] = 'Sheet 20: tanpa data, data tidak lengkap (kasus 14)';

                continue;
            }

            $rowCount += $this->writeDay($sheet, $date, $pattern, $headerRow, $rng);
        }

        if ($dirty) {
            $dirtyCases = array_merge($dirtyCases, $this->injectDirtyCases($spreadsheet, $daysInMonth));
        }

        (new Xlsx($spreadsheet))->save($outPath);

        return [
            'path' => $outPath,
            'sheets' => $daysInMonth + 1,
            'rows' => $rowCount,
            'patterns' => $patternCounts,
            'dirty_cases' => $dirtyCases,
        ];
    }

    private function patternFor(Randomizer $rng): DayPattern
    {
        $roll = $rng->getInt(1, 100);

        return match (true) {
            $roll <= 30 => DayPattern::Light,
            $roll <= 75 => DayPattern::Normal,
            default => DayPattern::Peak,
        };
    }

    private function titleDate(CarbonImmutable $date): string
    {
        return sprintf('%02d %s %d', $date->day, self::BULAN[$date->month - 1], $date->year);
    }

    private function buildMechanicSheet(Spreadsheet $spreadsheet): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Mekanik');
        $sheet->setCellValue('A1', 'Kode');
        $sheet->setCellValue('B1', 'Nama');

        foreach (self::MECHANICS as $i => $mechanic) {
            $sheet->setCellValue('A'.($i + 2), $mechanic['code']);
            $sheet->setCellValue('B'.($i + 2), $mechanic['name']);
        }
    }

    private function writeHeader(Worksheet $sheet, int $headerRow): void
    {
        foreach (self::HEADERS as $col => $title) {
            $sheet->setCellValue([$col + 1, $headerRow], $title);
        }
    }

    /**
     * Menulis satu sheet tanggal dan mengembalikan jumlah baris data.
     * Tiap shift dikerjakan oleh 2 mekanik berbeda (FEAT-02 bagian c).
     */
    private function writeDay(Worksheet $sheet, CarbonImmutable $date, DayPattern $pattern, int $headerRow, Randomizer $rng): int
    {
        $this->writeHeader($sheet, $headerRow);

        $row = $headerRow + 1;
        $rows = 0;
        $moTotal = $rng->getInt($pattern->moRange()['min'], $pattern->moRange()['max']);
        $moPerShift = (int) ceil($moTotal / count(self::SHIFTS));
        $moSeq = 0;

        foreach (self::SHIFTS as $shiftIndex => $shift) {
            [$mechA, $mechB] = $this->pickTwoMechanics($rng);

            for ($m = 0; $m < $moPerShift && $moSeq < $moTotal; $m++) {
                $moSeq++;
                $mechanic = self::MECHANICS[$m % 2 === 0 ? $mechA : $mechB];
                $moNumber = self::MO_PREFIX.str_pad((string) ($date->day * 100 + $moSeq), 5, '0', STR_PAD_LEFT);
                $unit = 'RTP0'.$rng->getInt(100, 199);
                $vst = $rng->getInt($pattern->vstHoursRange()['min'], $pattern->vstHoursRange()['max']) / 4;

                $segments = $rng->getInt(1, 3);
                $cursor = $this->shiftStartMinutes($shiftIndex) + $rng->getInt(0, 3) * 30;

                for ($s = 0; $s < $segments; $s++) {
                    $duration = $rng->getInt(60, 180);
                    $startMin = $cursor;
                    $endMin = $cursor + $duration;
                    $done = $rng->getInt(1, 100) <= $pattern->doneProbabilityPercent();
                    $text = $done
                        ? self::DONE_TEXT[$rng->getInt(0, count(self::DONE_TEXT) - 1)]
                        : self::PENDING_TEXT[$rng->getInt(0, count(self::PENDING_TEXT) - 1)];

                    $first = $s === 0;
                    $sheet->setCellValue([1, $row], $rows + 1);
                    $sheet->setCellValue([2, $row], $first ? $date->format('d/m/Y') : null);
                    $sheet->setCellValue([3, $row], $first ? $shift : null);
                    $sheet->setCellValue([4, $row], $first ? $mechanic['code'] : null);
                    $sheet->setCellValue([5, $row], $first ? $unit : null);
                    $sheet->setCellValue([6, $row], $first ? $moNumber : null);
                    $sheet->setCellValue([8, $row], $text);
                    $sheet->setCellValue([9, $row], 'Repair');
                    $sheet->setCellValue([10, $row], $first ? $vst : null);
                    $sheet->setCellValue([11, $row], $startMin / 1440);
                    $sheet->setCellValue([12, $row], $endMin / 1440);

                    $cursor = $endMin + 10;
                    $row++;
                    $rows++;
                }

                // Baris kosong pemisah antar blok (FEAT-02 bagian c).
                $row++;
            }
        }

        return $rows;
    }

    /**
     * @return array{0: int, 1: int} dua indeks mekanik yang berbeda
     */
    private function pickTwoMechanics(Randomizer $rng): array
    {
        $a = $rng->getInt(0, count(self::MECHANICS) - 1);
        $b = $rng->getInt(0, count(self::MECHANICS) - 2);
        if ($b >= $a) {
            $b++;
        }

        return [$a, $b];
    }

    private function shiftStartMinutes(int $shiftIndex): int
    {
        return match ($shiftIndex) {
            0 => 7 * 60,
            1 => 15 * 60,
            default => 23 * 60,
        };
    }

    /**
     * Kasus kotor 2–13, 15–17 (kasus 1 dan 14 ditangani di generate()).
     * Setiap kasus mengubah satu baris pada sheet yang sudah ada, supaya lokasinya bisa dilaporkan.
     *
     * @return list<string>
     */
    private function injectDirtyCases(Spreadsheet $spreadsheet, int $daysInMonth): array
    {
        $cases = [];

        $this->setRow($spreadsheet, '01', 110, ['F' => '-', 'H' => 'Replace oil filter', 'K' => 0.25, 'L' => 0.3]);
        $cases[] = 'Sheet 01 baris 110: MO "-" dengan jam kerja (kasus 2)';

        $this->setRow($spreadsheet, '02', 120, ['C' => 'S2', 'H' => 'Shift akhir', 'K' => 0.9, 'L' => 0]);
        $cases[] = 'Sheet 02 baris 120: Finish 00:00 di S2 (kasus 3)';

        $this->setRow($spreadsheet, '03', 130, ['C' => 'S3', 'H' => 'Overnight check', 'K' => 0.9583, 'L' => 0.2917]);
        $cases[] = 'Sheet 03 baris 130: Overnight 23:00–07:00 di S3 (kasus 4)';

        $this->setRow($spreadsheet, '04', 140, ['C' => 'S1', 'H' => 'Finish lebih awal', 'K' => 0.625, 'L' => 0.2917]);
        $cases[] = 'Sheet 04 baris 140: Finish < Start di S1 (kasus 5)';

        $this->setRow($spreadsheet, '05', 150, ['H' => 'Start saja', 'K' => 0.3333]);
        $cases[] = 'Sheet 05 baris 150: hanya Start terisi (kasus 6)';

        $this->setRow($spreadsheet, '06', 160, ['C' => 'Pagi', 'H' => 'Shift nama Pagi']);
        $this->setRow($spreadsheet, '06', 161, ['C' => '3', 'H' => 'Shift angka 3']);
        $cases[] = 'Sheet 06 baris 160–161: shift "Pagi" dan "3" (kasus 7)';

        $this->setRow($spreadsheet, '07', 170, ['C' => 'Siang', 'H' => 'Shift tidak dikenal']);
        $cases[] = 'Sheet 07 baris 170: shift "Siang" (kasus 8)';

        // Kasus 9: kolom Finish (L) dikosongkan seluruhnya, sehingga header inti hilang.
        $sheet13 = $spreadsheet->getSheetByName('13');
        if ($sheet13 !== null) {
            $sheet13->setCellValue('L5', null);
            $cases[] = 'Sheet 13: header "Finish" hilang (kasus 9)';
        }

        $this->setRow($spreadsheet, '08', 180, ['D' => 'Andi Rahman']);
        $cases[] = 'Sheet 08 baris 180: mekanik nama lengkap "Andi Rahman" (kasus 10)';

        $this->setRow($spreadsheet, '09', 190, ['D' => 'XYZ']);
        $this->setRow($spreadsheet, '09', 191, ['D' => 'MP/AR']);
        $cases[] = 'Sheet 09 baris 190–191: mekanik "XYZ" dan "MP/AR" (kasus 11)';

        $this->setRow($spreadsheet, '10', 200, ['K' => '07.30', 'L' => '7:30 PM']);
        $cases[] = 'Sheet 10 baris 200: waktu teks "07.30" dan "7:30 PM" (kasus 12)';

        $this->setRow($spreadsheet, '11', 210, ['J' => '2,5']);
        $cases[] = 'Sheet 11 baris 210: VST teks "2,5" (kasus 13)';

        $this->setRow($spreadsheet, '15', 220, ['H' => 'Not ready, waiting for part']);
        $cases[] = 'Sheet 15 baris 220: keyword negasi "Not ready" (kasus 15)';

        $this->setRow($spreadsheet, '16', 230, ['H' => 'Replace broken bolt']);
        $cases[] = 'Sheet 16 baris 230: false-positive "broken" (kasus 16)';

        if ($daysInMonth < 31) {
            // Kasus 17: sheet "31" di bulan 30 hari berisi data.
            $sheet31 = $spreadsheet->createSheet();
            $sheet31->setTitle('31');
            $sheet31->setCellValue('A5', 'No.');
            $sheet31->setCellValue('H6', 'Data di tanggal 31 pada bulan 30 hari');
            $cases[] = 'Sheet 31: data pada tanggal yang tidak ada di bulan ini (kasus 17)';
        }

        return $cases;
    }

    /**
     * @param  array<string, string|float|int|null>  $cells  kolom huruf => nilai
     */
    private function setRow(Spreadsheet $spreadsheet, string $sheetName, int $row, array $cells): void
    {
        $sheet = $spreadsheet->getSheetByName($sheetName);
        if ($sheet === null) {
            return;
        }

        foreach ($cells as $column => $value) {
            $sheet->setCellValue($column.$row, $value);
        }
    }
}
