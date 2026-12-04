<?php

namespace App\Services\Blocks;

use App\Models\Mechanic;
use App\Services\Status\KeywordClassifier;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Melengkapi work log hasil SheetParser dengan field turunan yang dibutuhkan
 * JobBlockBuilder dan status MO: start_at, finish_at, mechanic_code, status_hit,
 * pending_reason_hit, is_waiting_travel, row_key.
 * Murni: tanpa menulis DB.
 */
final class WorkLogEnricher
{
    public function __construct(private readonly KeywordClassifier $classifier = new KeywordClassifier) {}

    /**
     * @param  list<array<string, mixed>>  $logs
     * @return Collection<int, array<string, mixed>>
     */
    public function enrich(array $logs): Collection
    {
        $codes = Mechanic::query()->pluck('code', 'id');

        return collect($logs)->map(function (array $log) use ($codes): array {
            $date = CarbonImmutable::parse($log['work_date']);
            $startAt = $this->at($date, $log['start_minute'] ?? null, $log['shift'] ?? null, true);
            $finishAt = $this->at($date, $log['finish_minute'] ?? null, $log['shift'] ?? null, false);

            // Konsisten dengan DurationCalculator: overnight dan finish 24:00/00:00 bergeser ke hari berikutnya.
            if ($startAt && $finishAt && $finishAt < $startAt) {
                $finishAt = $finishAt->addDay();
            }

            $classified = $this->classifier->classify(
                $log['description'] ?? null,
                $log['remarks'] ?? null,
                $log['job_category'] ?? null,
            );

            return $log + [
                'work_date' => $date,
                'start_at' => $startAt,
                'finish_at' => $finishAt,
                'mechanic_code' => isset($log['mechanic_id']) ? $codes->get($log['mechanic_id']) : null,
                'status_hit' => $classified['status_hit']?->value,
                'pending_reason_hit' => $classified['pending_reason_hit']?->value,
                'is_waiting_travel' => $classified['is_waiting_travel'],
                'negation_hit' => $classified['negation_hit'],
                'row_key' => $log['sheet_name'].'-'.$log['excel_row'],
            ];
        });
    }

    /**
     * Menit sejak 00:00 menjadi waktu absolut. Untuk overnight, jam sebelum 12:00 milik hari berikutnya.
     */
    private function at(CarbonImmutable $date, ?int $minutes, ?string $shift, bool $isStart): ?CarbonImmutable
    {
        if ($minutes === null) {
            return null;
        }

        $base = $date->startOfDay();

        if ($shift === 'overnight' && $minutes < 720) {
            $base = $base->addDay();
        }

        return $base->addMinutes($minutes);
    }
}
