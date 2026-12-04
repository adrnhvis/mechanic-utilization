<?php

namespace App\Filament\Resources\ClusteringRuns\Pages;

use App\Filament\Resources\ClusteringRuns\ClusteringRunResource;
use Filament\Resources\Pages\ListRecords;

class ListClusteringRuns extends ListRecords
{
    protected static string $resource = ClusteringRunResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
