<?php

namespace App\Services\Import;

use App\Enums\Shift;
use Carbon\CarbonImmutable;

/**
 * Menyusun baris satu sheet tanggal menjadi work log di memori (PRD §7.1 langkah 4–5).
 * Tanpa DB: mekanik dan persistensi ditangani di tahap berikutnya.
 */
final class SheetParser
{
    public function __construct(
        private readonly HeaderLocator $headers = new HeaderLocator,
        private readonly ValueParser $values = new ValueParser,
        private readonly DurationCalculator $durations = new DurationCalculator,
    ) {}

    /**
     * @param  array<int, array<int, string|null>>  $rows  baris => kolom(1-based) => teks
     * @return array{logs: list<array<string, mixed>>, header_row: ?int, warnings: list<string>, header_issue: ?array{sheet: string, missing: list<string>}}
     */
    public function parse(string $sheetName, array $rows, CarbonImmutable $sheetDate): array
    {
        $located = $this->headers->locate($rows);

        if (! isset($located['header_row'])) {
            return [
                'logs' => [],
                'header_row' => null,
                'warnings' => ["Sheet {$sheetName}: header tidak ditemukan: ".implode(', ', $located['missing'])],
                'header_issue' => ['sheet' => $sheetName, 'missing' => $located['missing']],
            ];
        }

        $cols = $located['columns'];
        $resolver = new RowResolver;
        $logs = [];
        $maxRow = max(array_keys($rows) ?: [0]);

        for ($r = $located['data_start']; $r <= $maxRow; $r++) {
            $raw = $rows[$r] ?? [];
            $row = [
                'date' => $this->cell($raw, $cols, 'date'),
                'shift' => $this->cell($raw, $cols, 'shift'),
                'mechanic' => $this->cell($raw, $cols, 'mechanic'),
                'unit_number' => $this->cell($raw, $cols, 'unit_number'),
                'mo_number' => $this->cell($raw, $cols, 'mo_number'),
                'description' => $this->cell($raw, $cols, 'description'),
                'start' => $this->cell($raw, $cols, 'start'),
                'finish' => $this->cell($raw, $cols, 'finish'),
                'vst' => $this->cell($raw, $cols, 'vst'),
                'remarks' => $this->cell($raw, $cols, 'remarks'),
                'function_group' => $this->cell($raw, $cols, 'function_group'),
                'job_category' => $this->cell($raw, $cols, 'job_category'),
            ];

            $resolved = $resolver->resolve($row);
            if ($resolved === null) {
                continue;
            }

            $data = $resolved['row'];
            $shift = Shift::fromText($data['shift']);
            $startMin = $this->values->parseTimeToMinutes($data['start']);
            $finishMin = $this->values->parseTimeToMinutes($data['finish']);
            $duration = $this->durations->calculate($startMin, $finishMin, $shift?->value);

            $logs[] = [
                'sheet_name' => $sheetName,
                'excel_row' => $r,
                'work_date' => $this->dateOr($data['date'], $sheetDate),
                'shift' => $shift?->value,
                'shift_raw' => $data['shift'],
                'mechanic_raw' => $data['mechanic'],
                'unit_number' => $data['unit_number'],
                'mo_number' => $data['mo_number'],
                'description' => $data['description'],
                'remarks' => $data['remarks'],
                'job_category' => $data['job_category'],
                'vst_raw_minutes' => $this->values->parseVstToMinutes($data['vst']),
                'start_minute' => $startMin,
                'finish_minute' => $finishMin,
                'duration_minutes' => $duration['minutes'],
                'is_duration_valid' => $duration['valid'],
                'duration_anomaly' => $duration['anomaly'],
                'carried_fields' => $resolved['carried_fields'],
            ];
        }

        return ['logs' => $logs, 'header_row' => $located['header_row'], 'warnings' => [], 'header_issue' => null];
    }

    /**
     * @param  array<int, string|null>  $raw
     * @param  array<string, int>  $cols
     */
    private function cell(array $raw, array $cols, string $key): ?string
    {
        if (! isset($cols[$key])) {
            return null;
        }
        $value = $raw[$cols[$key]] ?? null;

        return ($value === null || trim($value) === '') ? null : trim($value);
    }

    private function dateOr(?string $text, CarbonImmutable $fallback): CarbonImmutable
    {
        $parsed = $text === null ? null : $this->values->parseDate($text);

        return $parsed ?? $fallback;
    }
}
