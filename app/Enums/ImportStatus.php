<?php

namespace App\Enums;

enum ImportStatus: string
{
    case Queued = 'queued';
    case Processing = 'processing';
    case Completed = 'completed';
    case CompletedWithWarnings = 'completed_with_warnings';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'Antri',
            self::Processing => 'Diproses',
            self::Completed => 'Selesai',
            self::CompletedWithWarnings => 'Selesai dengan peringatan',
            self::Failed => 'Gagal',
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Completed, self::CompletedWithWarnings, self::Failed], true);
    }
}
