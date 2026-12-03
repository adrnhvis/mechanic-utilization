<?php

namespace App\Filament\Resources\JobBlocks\Pages;

use App\Filament\Resources\JobBlocks\JobBlockResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListJobBlocks extends ListRecords
{
    protected static string $resource = JobBlockResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
