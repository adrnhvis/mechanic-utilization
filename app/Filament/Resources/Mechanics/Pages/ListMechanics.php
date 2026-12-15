<?php

namespace App\Filament\Resources\Mechanics\Pages;

use App\Filament\Resources\Mechanics\MechanicResource;
use App\Filament\Widgets\EmployeeOverview;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMechanics extends ListRecords
{
    protected static string $resource = MechanicResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Karyawan'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            EmployeeOverview::class,
        ];
    }
}
