<?php

namespace App\Filament\Resources\Mechanics\Pages;

use App\Filament\Resources\Mechanics\MechanicResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMechanic extends CreateRecord
{
    protected static string $resource = MechanicResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['name_normalized'] = strtolower(trim((string) preg_replace('/\s+/', ' ', (string) $data['name'])));

        return $data;
    }
}
