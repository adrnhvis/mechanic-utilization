<?php

namespace App\Services\Status;

use App\Enums\PendingReason;
use App\Enums\StatusHit;
use App\Enums\WorkOrderStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Status akhir MO (PRD §7.7, FEAT-04 FR-035 dan FR-036). Murni, tanpa DB.
 *
 * - Terkini: keyword terakhir dari semua log MO menentukan status.
 * - As-of tanggal X: hanya log dengan work_date <= X.
 * - Pending tanpa keyword sama sekali = no_keyword ("Belum Ada Status").
 */
final class WorkOrderStatusResolver
{
    /**
     * @param  Collection<int, array<string, mixed>>  $logs  log satu MO (status_hit, pending_reason_hit, work_date, shift, start_at, sheet_name, excel_row)
     * @return array{status: WorkOrderStatus, pending_reason: ?PendingReason, status_date: ?CarbonImmutable}
     */
    public function resolve(Collection $logs): array
    {
        $ordered = $logs->values()->all();
        usort($ordered, function (array $x, array $y): int {
            return [$x['work_date']->toDateString(), $this->shiftOrder($x['shift'] ?? null), $this->startKey($x), $this->rowKey($x)]
                <=> [$y['work_date']->toDateString(), $this->shiftOrder($y['shift'] ?? null), $this->startKey($y), $this->rowKey($y)];
        });
        $ordered = collect($ordered);

        $withKeyword = $ordered->filter(fn (array $l): bool => ($l['status_hit'] ?? null) !== null)->values();

        if ($withKeyword->isEmpty()) {
            return ['status' => WorkOrderStatus::Pending, 'pending_reason' => null, 'status_date' => null];
        }

        $last = $withKeyword->last();
        $statusDate = $last['work_date'];

        if ($last['status_hit'] === StatusHit::Done->value) {
            return ['status' => WorkOrderStatus::Done, 'pending_reason' => null, 'status_date' => $statusDate];
        }

        // Pending: alasan tertinggi dari log SETELAH keyword done terakhir (atau semua log bila tidak pernah done).
        $lastDoneIndex = $withKeyword->search(fn (array $l): bool => $l['status_hit'] === StatusHit::Done->value);
        $considered = $lastDoneIndex === false
            ? $withKeyword
            : $withKeyword->slice($lastDoneIndex + 1);

        $reasons = $considered
            ->pluck('pending_reason_hit')
            ->filter()
            ->map(fn (string $r): PendingReason => PendingReason::from($r))
            ->sortBy(fn (PendingReason $r): int => $r->priority());

        return [
            'status' => WorkOrderStatus::Pending,
            'pending_reason' => $reasons->first(),
            'status_date' => $statusDate,
        ];
    }

    /**
     * Log MO sampai tanggal $asOf (inklusif) lalu di-resolve. Dipakai Dashboard dan backlog.
     *
     * @param  Collection<int, array<string, mixed>>  $logs
     * @return array{status: WorkOrderStatus, pending_reason: ?PendingReason, status_date: ?CarbonImmutable}
     */
    public function asOf(Collection $logs, CarbonImmutable $asOf): array
    {
        return $this->resolve($logs->filter(fn (array $l): bool => $l['work_date']->lessThanOrEqualTo($asOf))->values());
    }

    private function startKey(array $log): string
    {
        return $log['start_at'] ? $log['start_at']->toDateTimeString() : '9999';
    }

    private function rowKey(array $log): string
    {
        return $log['sheet_name'].'-'.str_pad((string) $log['excel_row'], 6, '0', STR_PAD_LEFT);
    }

    private function shiftOrder(?string $shift): int
    {
        return match ($shift) {
            'morning' => 1,
            'evening' => 2,
            'overnight' => 3,
            default => 4,
        };
    }
}
