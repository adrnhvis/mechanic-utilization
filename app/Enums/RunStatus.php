<?php

namespace App\Enums;

enum RunStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'Antri',
            self::Running => 'Berjalan',
            self::Completed => 'Selesai',
            self::Failed => 'Gagal',
        };
    }

    public function isFinal(): bool
    {
        return $this === self::Completed || $this === self::Failed;
    }
}
