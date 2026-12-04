<?php

namespace App\Enums;

enum WorkloadFeature: string
{
    case ActiveMoCount = 'active_mo_count';
    case VstDemandMinutes = 'vst_demand_minutes';
    case BacklogPendingMo = 'backlog_pending_mo';
    case WaitingTravelRatioBp = 'waiting_travel_ratio_bp';
    case ActiveMechanicCount = 'active_mechanic_count';

    public function label(): string
    {
        return match ($this) {
            self::ActiveMoCount => 'Jumlah MO aktif',
            self::VstDemandMinutes => 'Total VST (jam)',
            self::BacklogPendingMo => 'Backlog MO Pending',
            self::WaitingTravelRatioBp => 'Rasio waiting/travel',
            self::ActiveMechanicCount => 'Jumlah mekanik aktif',
        };
    }

    /** Kolom di daily_workloads yang menjadi sumber nilai fitur. */
    public function column(): string
    {
        return $this->value;
    }
}
