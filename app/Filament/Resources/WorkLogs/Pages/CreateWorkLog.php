<?php

namespace App\Filament\Resources\WorkLogs\Pages;

use App\Filament\Resources\WorkLogs\WorkLogResource;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\Blocks\ManualWorkLogService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Auth\AuthenticationException;

class CreateWorkLog extends CreateRecord
{
    protected static string $resource = WorkLogResource::class;

    /**
     * Work log manual disimpan lewat service agar blok, status MO, anomali, dan beban kerja dibangun ulang.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): WorkLog
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            throw new AuthenticationException;
        }

        return app(ManualWorkLogService::class)->create($data, $user);
    }
}
