<?php

namespace App\Filament\Resources\Imports\Pages;

use App\Enums\ImportStatus;
use App\Filament\Resources\Imports\ImportResource;
use App\Jobs\ProcessImportJob;
use App\Models\Import;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Storage;

class CreateImport extends CreateRecord
{
    protected static string $resource = ImportResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Import
    {
        $tmp = $data['berkas'];
        $hash = hash_file('sha256', Storage::disk('local')->path($tmp));

        $year = (int) $data['period_year'];
        $month = (int) $data['period_month'];
        $stored = sprintf('imports/%04d/%02d/%s.xlsx', $year, $month, $hash);

        // Root disk 'local' sudah storage/app/private, jadi path tanpa awalan 'private/'.
        Storage::disk('local')->move($tmp, $stored);

        $import = Import::query()->create([
            'user_id' => auth()->id(),
            'original_filename' => basename($tmp),
            'stored_path' => $stored,
            'file_hash' => $hash,
            'period_year' => $year,
            'period_month' => $month,
            'status' => ImportStatus::Queued,
            'is_active' => false,
        ]);

        ProcessImportJob::dispatch($import->id);

        return $import;
    }
}
