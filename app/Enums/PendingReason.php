<?php

namespace App\Enums;

enum PendingReason: string
{
    case WaitingPart = 'waiting_part';
    case MoveJob = 'move_job';
    case HandOver = 'hand_over';

    /**
     * Prioritas: Waiting Part > Move Job > Hand Over (PRD FR-03.1).
     */
    public function priority(): int
    {
        return match ($this) {
            self::WaitingPart => 1,
            self::MoveJob => 2,
            self::HandOver => 3,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::WaitingPart => 'Waiting Part',
            self::MoveJob => 'Move Job',
            self::HandOver => 'Hand Over',
        };
    }
}
