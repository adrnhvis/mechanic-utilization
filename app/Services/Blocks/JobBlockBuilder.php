<?php

namespace App\Services\Blocks;

use App\Enums\Shift;
use Illuminate\Support\Collection;

/**
 * Membentuk blok pekerjaan dari work log (PRD §7.8, FEAT-04 FR-02.7).
 * Murni: menerima work log di memori, mengembalikan daftar blok siap simpan.
 * Tidak menulis DB; penyimpanan dilakukan oleh pemanggil dalam transaksi import.
 */
final class JobBlockBuilder
{
    /**
     * @param  Collection<int, array<string, mixed>>  $logs  work log dengan mechanic_id dan mo_number terisi
     * @return list<array<string, mixed>>
     */
    public function build(Collection $logs): array
    {
        $eligible = $logs
            ->filter(fn (array $l): bool => ($l['mo_number'] ?? null) !== null && ($l['mechanic_id'] ?? null) !== null)
            ->values();

        $groups = $eligible->groupBy(fn (array $l): string => implode('|', [
            $l['work_date']->toDateString(),
            $l['shift'] ?? 'X',
            $l['mechanic_id'],
            $l['mo_number'],
        ]));

        // Urutan kemunculan pertama (sheet, baris) menentukan seq per (tanggal, shift, mekanik).
        $ordered = $groups->sortBy(fn (Collection $g): string => sprintf('%s-%06d', $g->first()['sheet_name'], $g->first()['excel_row']));

        $seqCounter = [];
        $blocks = [];

        foreach ($ordered as $group) {
            $first = $group->first();
            $shiftCode = $this->shiftCode($first['shift'] ?? null);
            $contextKey = $first['work_date']->toDateString().'|'.($first['shift'] ?? 'X').'|'.$first['mechanic_id'];
            $seqCounter[$contextKey] = ($seqCounter[$contextKey] ?? 0) + 1;
            $seq = $seqCounter[$contextKey];

            $vstValues = $group->pluck('vst_raw_minutes')->filter(fn ($v): bool => $v !== null && $v >= 0)->values();
            $statusLogs = $group->filter(fn (array $l): bool => ($l['status_hit'] ?? null) !== null);
            $blockStatus = $statusLogs->isEmpty() ? null : $statusLogs->last()['status_hit'];

            $blocks[] = [
                'job_block_code' => sprintf('%s|%s|%s|%s|%d', $first['work_date']->toDateString(), $shiftCode, $first['mechanic_code'], $first['mo_number'], $seq),
                'display_job_id' => sprintf('%s|%s|%s|%d', $first['work_date']->format('d'), $shiftCode, $first['mechanic_code'], $seq),
                'work_date' => $first['work_date']->toDateString(),
                'shift' => $first['shift'] ?? null,
                'mechanic_id' => $first['mechanic_id'],
                'mechanic_code' => $first['mechanic_code'],
                'mo_number' => $first['mo_number'],
                'unit_number' => $group->first(fn (array $l): bool => ($l['unit_number'] ?? null) !== null)['unit_number'] ?? null,
                'seq' => $seq,
                'entry_count' => $group->count(),
                'first_start_at' => $group->pluck('start_at')->filter()->min(),
                'last_finish_at' => $group->pluck('finish_at')->filter()->max(),
                'total_minutes' => (int) $group->sum('duration_minutes'),
                'vst_excel_minutes' => $vstValues->isEmpty() ? null : (int) $vstValues->sum(),
                'vst_excel_count' => $vstValues->count(),
                'block_status' => $blockStatus,
                'log_keys' => $group->pluck('row_key')->all(),
            ];
        }

        return $blocks;
    }

    private function shiftCode(?string $shift): string
    {
        $enum = Shift::tryFrom($shift ?? '');

        return $enum?->code() ?? 'SX';
    }
}
