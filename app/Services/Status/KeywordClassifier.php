<?php

namespace App\Services\Status;

use App\Enums\PendingReason;
use App\Enums\StatusHit;

/**
 * Klasifikasi keyword status per baris (PRD §7.7, FEAT-03 bagian e).
 * Satu-satunya tempat definisi pola keyword.
 */
final class KeywordClassifier
{
    /** Word boundary (\b) wajib: mencegah false-positive "broken", "socket", "remove top", "bookcase", "okay". */
    private const DONE_PATTERN = '/\b(ok|completed|ready)\b/i';

    private const PENDING_PATTERN = '/\b(hand over job|hand over|handover|over handle|overhandle|waiting part|move to|moved to|move job)\b/i';

    private const TRAVEL_PATTERN = '/\b(travel|travelling|traveling|waiting)\b/i';

    /** Kata negasi yang membatalkan keyword done jika berada dalam 2 kata sebelumnya. */
    private const NEGATION_PATTERN = '/\b(not|no|belum|blm|tidak|tdk|bukan)\b(\s+\S+)?\s*$/i';

    /**
     * @return array{status_hit: ?StatusHit, pending_reason_hit: ?PendingReason, negation_hit: bool, is_waiting_travel: bool}
     */
    public function classify(?string $description, ?string $remarks, ?string $jobCategory = null): array
    {
        $text = $this->normalize(trim(($description ?? '').' | '.($remarks ?? '')));

        $hits = [];
        $negated = false;

        foreach ($this->matches(self::DONE_PATTERN, $text) as [$keyword, $offset]) {
            $prefix = substr($text, 0, $offset);
            if (preg_match(self::NEGATION_PATTERN, $prefix) === 1) {
                $negated = true;

                continue;
            }
            $hits[] = ['offset' => $offset, 'status' => StatusHit::Done, 'reason' => null];
        }

        foreach ($this->matches(self::PENDING_PATTERN, $text) as [$keyword, $offset]) {
            $hits[] = ['offset' => $offset, 'status' => StatusHit::Pending, 'reason' => $this->reasonOf($keyword)];
        }

        $statusHit = null;
        $reasonHit = null;

        if ($hits !== []) {
            usort($hits, fn (array $a, array $b): int => $b['offset'] <=> $a['offset']);
            $statusHit = $hits[0]['status'];

            $reasons = array_filter(array_column($hits, 'reason'));
            if ($reasons !== []) {
                usort($reasons, fn (PendingReason $a, PendingReason $b): int => $a->priority() <=> $b->priority());
                $reasonHit = $reasons[0];
            }
        }

        $travelText = $this->normalize(($description ?? '').' '.($jobCategory ?? ''));

        return [
            'status_hit' => $statusHit,
            'pending_reason_hit' => $reasonHit,
            'negation_hit' => $negated,
            'is_waiting_travel' => preg_match(self::TRAVEL_PATTERN, $travelText) === 1,
        ];
    }

    private function normalize(string $text): string
    {
        $text = str_replace(["\u{00A0}", "\t"], ' ', $text);

        return trim((string) preg_replace('/\s+/', ' ', $text));
    }

    /**
     * @return list<array{0: string, 1: int}> pasangan [kata, offset byte]
     */
    private function matches(string $pattern, string $text): array
    {
        preg_match_all($pattern, $text, $m, PREG_OFFSET_CAPTURE);

        return array_map(fn (array $match): array => [strtolower($match[0]), $match[1]], $m[0] ?? []);
    }

    private function reasonOf(string $keyword): PendingReason
    {
        return match (true) {
            str_contains($keyword, 'waiting part') => PendingReason::WaitingPart,
            str_contains($keyword, 'move') => PendingReason::MoveJob,
            default => PendingReason::HandOver,
        };
    }
}
