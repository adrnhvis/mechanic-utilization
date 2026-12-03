<?php

namespace App\Filament\Resources\Anomalies\Pages;

use App\Filament\Resources\Anomalies\AnomalyResource;
use App\Filament\Widgets\AnomalyCountsByCode;
use Filament\Resources\Pages\ListRecords;

class ListAnomalies extends ListRecords
{
    protected static string $resource = AnomalyResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            AnomalyCountsByCode::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
