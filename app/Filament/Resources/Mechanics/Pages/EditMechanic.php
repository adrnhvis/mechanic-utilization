<?php

namespace App\Filament\Resources\Mechanics\Pages;

use App\Filament\Resources\Mechanics\MechanicResource;
use App\Services\Employees\EmployeeAccountService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use InvalidArgumentException;

class EditMechanic extends EditRecord
{
    protected static string $resource = MechanicResource::class;

    private ?string $akunPassword = null;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->akunPassword = ! empty($data['buat_akun']) && filled($data['password'] ?? null)
            ? (string) $data['password']
            : null;

        unset($data['buat_akun'], $data['password'], $data['password_confirmation']);

        $data['name_normalized'] = strtolower(trim((string) preg_replace('/\s+/', ' ', (string) $data['name'])));

        return $data;
    }

    protected function afterSave(): void
    {
        if ($this->akunPassword === null) {
            return;
        }

        try {
            $user = app(EmployeeAccountService::class)->create($this->record, $this->akunPassword);

            Notification::make()
                ->title('Akun mobile dibuat')
                ->body('Login: kode '.$this->record->code.' ('.$user->email.')')
                ->success()
                ->send();
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->title('Akun mobile gagal dibuat')
                ->body($exception->getMessage())
                ->danger()
                ->send();
        }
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
