<?php

namespace App\Filament\Resources\WorkLogs\Pages;

use App\Filament\Resources\WorkLogs\WorkLogResource;
use App\Services\Blocks\ManualWorkLogService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditWorkLog extends EditRecord
{
    protected static string $resource = WorkLogResource::class;

    /**
     * Perubahan entri manual juga membangun ulang seluruh agregat bulan tersebut.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(ManualWorkLogService::class)->update($record, $data);
    }

    /**
     * Hapus disediakan sebagai aksi tabel karena harus lewat ManualWorkLogService,
     * bukan delete model biasa.
     */
    protected function getHeaderActions(): array
    {
        return [];
    }
}
