<?php

namespace App\Enums;

enum WorkOrderStatus: string
{
    case Done = 'done';
    case Pending = 'pending';

    public function label(): string
    {
        return match ($this) {
            self::Done => 'Done',
            self::Pending => 'Pending',
        };
    }
}
