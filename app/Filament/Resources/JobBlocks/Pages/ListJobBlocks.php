<?php

namespace App\Filament\Resources\JobBlocks\Pages;

use App\Filament\Resources\JobBlocks\JobBlockResource;
use Filament\Resources\Pages\ListRecords;

class ListJobBlocks extends ListRecords
{
    protected static string $resource = JobBlockResource::class;

    /**
     * Blok pekerjaan adalah agregat dari work log, jadi tidak dibuat langsung di sini.
     * Input manual tersedia di halaman Input Kerja.
     */
    protected function getHeaderActions(): array
    {
        return [];
    }
}
