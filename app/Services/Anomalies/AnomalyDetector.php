<?php

namespace App\Services\Anomalies;

use App\Enums\AnomalyCode;
use Illuminate\Support\Collection;

/**
 * Mendeteksi 7 anomali MVP (PRD §8, FEAT-04 bagian e). Murni: menerima log, mengembalikan daftar anomali.
 * Tidak memotong jam apa pun; anomali hanya penanda (PRD §1.2 prinsip "jam tidak pernah dipotong").
 */
final class AnomalyDetector
{
    public const UNKNOWN_MECHANIC_ROW_LIMIT = 20;

    /**
     * @param  Collection<int, array<string, mixed>>  $logs  log yang sudah di-enrich
     * @param  int  $minutesPerShift  batas menit per mekanik per shift (kontrak pada work_date)
     * @return list<array<string, mixed>> anomali siap simpan
     */
    public function detect(Collection $logs, int $minutesPerShift, array $headerIssues = []): array
    {
        $anomalies = [];

        foreach ($headerIssues as $issue) {
            $anomalies[] = $this->make(AnomalyCode::HeaderNotFound, $issue['sheet'], null, null, null, "Sheet {$issue['sheet']}: header tidak ditemukan", ['missing' => $issue['missing']]);
        }

        foreach ($logs as $log) {
            if ($log['start_minute'] === null && $log['finish_minute'] !== null
                || $log['start_minute'] !== null && $log['finish_minute'] === null) {
                $anomalies[] = $this->fromLog(AnomalyCode::MissingStartOrFinish, $log, 'Hanya salah satu dari Start/Finish yang terisi');
            }

            if (($log['duration_anomaly'] ?? null) === 'NEGATIVE_DURATION') {
                $anomalies[] = $this->fromLog(AnomalyCode::NegativeDuration, $log, 'Finish lebih awal dari Start');
            }

            if (($log['duration_minutes'] ?? 0) > 0 && $log['mo_number'] === null) {
                $anomalies[] = $this->fromLog(AnomalyCode::HoursWithoutMo, $log, 'Jam kerja tanpa MO');
            }

            if (($log['shift'] ?? null) === null && ($log['shift_raw'] ?? null) !== null) {
                $anomalies[] = $this->fromLog(AnomalyCode::UnknownShift, $log, "Shift '{$log['shift_raw']}' tidak dikenali");
            }
        }

        $anomalies = array_merge($anomalies, $this->unknownMechanics($logs));
        $anomalies = array_merge($anomalies, $this->shiftLimit($logs, $minutesPerShift));

        return $anomalies;
    }

    /**
     * Satu anomali per kombinasi (tanggal, shift, mekanik) yang melebihi batas. Total tetap, tidak dipotong.
     *
     * @param  Collection<int, array<string, mixed>>  $logs
     * @return list<array<string, mixed>>
     */
    public function shiftLimit(Collection $logs, int $minutesPerShift): array
    {
        $groups = $logs
            ->filter(fn (array $l): bool => ($l['shift'] ?? null) !== null && ($l['mechanic_id'] ?? null) !== null)
            ->groupBy(fn (array $l): string => $l['work_date']->toDateString().'|'.$l['shift'].'|'.$l['mechanic_id']);

        $out = [];
        foreach ($groups as $group) {
            $total = (int) $group->sum('duration_minutes');
            if ($total <= $minutesPerShift) {
                continue;
            }

            $first = $group->first();
            $excess = $total - $minutesPerShift;
            $out[] = [
                'code' => AnomalyCode::ExceedsMaxShiftHours->value,
                'severity' => AnomalyCode::ExceedsMaxShiftHours->severity()->value,
                'sheet_name' => $first['sheet_name'],
                'excel_row' => $first['excel_row'],
                'work_date' => $first['work_date']->toDateString(),
                'mechanic_id' => $first['mechanic_id'],
                'message' => sprintf(
                    '%s · %s · %s: %s jam (batas %s jam, lebih %s jam)',
                    $first['mechanic_code'] ?? '?',
                    $first['work_date']->format('d M Y'),
                    $first['shift_code'] ?? $first['shift'],
                    $this->hours($total),
                    $this->hours($minutesPerShift),
                    $this->hours($excess),
                ),
                'context' => [
                    'work_date' => $first['work_date']->toDateString(),
                    'shift' => $first['shift'],
                    'mechanic_code' => $first['mechanic_code'] ?? null,
                    'actual_minutes' => $total,
                    'limit_minutes' => $minutesPerShift,
                    'excess_minutes' => $excess,
                    'row_keys' => $group->pluck('row_key')->values()->all(),
                ],
            ];
        }

        return $out;
    }

    /**
     * Satu anomali per (nilai mekanik tak dikenal). Baris dicatat maksimal 20.
     *
     * @param  Collection<int, array<string, mixed>>  $logs
     * @return list<array<string, mixed>>
     */
    private function unknownMechanics(Collection $logs): array
    {
        $unknown = $logs->filter(fn (array $l): bool => ($l['mechanic_unknown'] ?? false) === true)
            ->groupBy(fn (array $l): string => strtolower(trim((string) $l['mechanic_raw'])));

        $out = [];
        foreach ($unknown as $raw => $group) {
            $first = $group->first();
            $rows = $group->take(self::UNKNOWN_MECHANIC_ROW_LIMIT)
                ->map(fn (array $l): array => ['sheet' => $l['sheet_name'], 'row' => $l['excel_row']])
                ->values()
                ->all();

            $out[] = [
                'code' => AnomalyCode::UnknownMechanic->value,
                'severity' => AnomalyCode::UnknownMechanic->severity()->value,
                'sheet_name' => $first['sheet_name'],
                'excel_row' => $first['excel_row'],
                'work_date' => null,
                'mechanic_id' => $first['mechanic_id'] ?? null,
                'message' => "Mekanik '{$first['mechanic_raw']}' tidak ada di sheet Mekanik ({$group->count()} baris)",
                'context' => [
                    'raw' => $first['mechanic_raw'],
                    'occurrences' => $group->count(),
                    'rows' => $rows,
                ],
            ];
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $log
     * @return array<string, mixed>
     */
    private function fromLog(AnomalyCode $code, array $log, string $message): array
    {
        return [
            'code' => $code->value,
            'severity' => $code->severity()->value,
            'sheet_name' => $log['sheet_name'],
            'excel_row' => $log['excel_row'],
            'work_date' => $log['work_date']->toDateString(),
            'mechanic_id' => $log['mechanic_id'] ?? null,
            'message' => $message,
            'context' => null,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $context
     * @return array<string, mixed>
     */
    private function make(AnomalyCode $code, string $sheet, ?int $row, ?string $date, ?int $mechanicId, string $message, ?array $context): array
    {
        return [
            'code' => $code->value,
            'severity' => $code->severity()->value,
            'sheet_name' => $sheet,
            'excel_row' => $row,
            'work_date' => $date,
            'mechanic_id' => $mechanicId,
            'message' => $message,
            'context' => $context,
        ];
    }

    private function hours(int $minutes): string
    {
        return number_format($minutes / 60, 2, ',', '.');
    }
}
