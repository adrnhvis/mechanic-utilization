<?php

namespace App\Filament\Resources\Mechanics\Pages;

use App\Filament\Resources\Mechanics\MechanicResource;
use Filament\Resources\Pages\EditRecord;

class EditMechanic extends EditRecord
{
    protected static string $resource = MechanicResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['name_normalized'] = strtolower(trim((string) preg_replace('/\s+/', ' ', (string) $data['name'])));

        return $data;
    }

    /**
     * Hapus tidak disediakan: mekanik tersimpan untuk data historis dan blok pekerjaan mereferensikannya.
     * Gunakan status Aktif/Nonaktif dan menu Akun.
     */
    protected function getHeaderActions(): array
    {
        return [];
    }
}
