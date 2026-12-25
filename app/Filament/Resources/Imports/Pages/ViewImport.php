<?php

namespace App\Filament\Resources\Imports\Pages;

use App\Filament\Resources\Imports\ImportResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewImport extends ViewRecord
{
    protected static string $resource = ImportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('unggah')
                ->label('Unggah Daily Report')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->url(ImportResource::getUrl('create')),
        ];
    }
}
