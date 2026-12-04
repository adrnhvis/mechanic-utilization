<?php

namespace App\Services\Ai;

use App\Enums\ClusterLabel;

final class CapacitySuggestion
{
    public function __construct(
        public readonly ClusterLabel $label,
        public readonly float $jarak,
        public readonly int $mekanikPerShift,
        public readonly int $gapVsContract,
        public readonly string $risiko,
        public readonly bool $diLuarJangkauan,
        public readonly float $maxMemberDistance,
    ) {}
}
