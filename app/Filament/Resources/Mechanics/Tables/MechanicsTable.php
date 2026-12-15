<?php

namespace App\Filament\Resources\Mechanics\Tables;

use App\Models\Mechanic;
use App\Services\Employees\EmployeeAccountService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class MechanicsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->paginated([25, 50])
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->fontFamily('mono'),
                TextColumn::make('name')->label('Nama')->searchable()->wrap(),
                TextColumn::make('is_registered')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                TextColumn::make('account_status')
                    ->label('Akun Mobile')
                    ->badge()
                    ->state(fn (Mechanic $record): string => match (true) {
                        $record->user === null => 'Belum ada',
                        $record->user->is_active => 'Aktif',
                        default => 'Nonaktif',
                    })
                    ->description(fn (Mechanic $record): ?string => $record->user?->email)
                    ->color(fn (string $state): string => match ($state) {
                        'Aktif' => 'success',
                        'Nonaktif' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('bulan_ini_count')
                    ->label('Pekerjaan Bulan Ini')
                    ->numeric(),
            ])
            ->filters([
                TernaryFilter::make('is_registered')->label('Aktif')->placeholder('Semua'),
                TernaryFilter::make('punya_akun')
                    ->label('Punya akun')
                    ->placeholder('Semua')
                    ->queries(
                        fn (Builder $query): Builder => $query->whereHas('user'),
                        fn (Builder $query): Builder => $query->whereDoesntHave('user'),
                    ),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('buatAkun')
                        ->label('Buat Akun Mobile')
                        ->icon('heroicon-o-user-plus')
                        ->visible(fn (Mechanic $record): bool => $record->user === null)
                        ->modalHeading(fn (Mechanic $record): string => 'Buat akun untuk '.$record->name)
                        ->modalDescription(fn (Mechanic $record): string => 'Karyawan login di aplikasi mobile memakai kode '.$record->code.' dan kata sandi ini.')
                        ->schema(self::skemaSandi())
                        ->action(function (Mechanic $record, array $data): void {
                            try {
                                $user = app(EmployeeAccountService::class)->create($record, (string) $data['password']);
                                Notification::make()
                                    ->title('Akun mobile dibuat')
                                    ->body('Login: kode '.$record->code.' ('.$user->email.')')
                                    ->success()
                                    ->send();
                            } catch (InvalidArgumentException $exception) {
                                Notification::make()->title($exception->getMessage())->danger()->send();
                            }
                        }),
                    Action::make('resetSandi')
                        ->label('Reset Kata Sandi')
                        ->icon('heroicon-o-key')
                        ->visible(fn (Mechanic $record): bool => $record->user !== null)
                        ->schema(self::skemaSandi())
                        ->action(function (Mechanic $record, array $data): void {
                            app(EmployeeAccountService::class)->resetPassword($record->user, (string) $data['password']);
                            Notification::make()->title('Kata sandi direset')->success()->send();
                        }),
                    Action::make('nonaktifkanAkun')
                        ->label('Nonaktifkan Akun')
                        ->icon('heroicon-o-no-symbol')
                        ->color('warning')
                        ->visible(fn (Mechanic $record): bool => $record->user?->is_active === true)
                        ->requiresConfirmation()
                        ->modalDescription('Karyawan tidak bisa login dan token aktifnya dicabut.')
                        ->action(function (Mechanic $record): void {
                            app(EmployeeAccountService::class)->setActive($record->user, false);
                            Notification::make()->title('Akun dinonaktifkan')->success()->send();
                        }),
                    Action::make('aktifkanAkun')
                        ->label('Aktifkan Akun')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->visible(fn (Mechanic $record): bool => $record->user !== null && ! $record->user->is_active)
                        ->action(function (Mechanic $record): void {
                            app(EmployeeAccountService::class)->setActive($record->user, true);
                            Notification::make()->title('Akun diaktifkan')->success()->send();
                        }),
                    Action::make('hapusAkun')
                        ->label('Hapus Akun')
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->visible(fn (Mechanic $record): bool => $record->user !== null)
                        ->requiresConfirmation()
                        ->modalDescription('Akun dihapus permanen. Data pekerjaan karyawan tetap tersimpan.')
                        ->action(function (Mechanic $record): void {
                            app(EmployeeAccountService::class)->delete($record->user);
                            Notification::make()->title('Akun dihapus')->success()->send();
                        }),
                ])
                    ->label('Akun')
                    ->icon('heroicon-o-user-circle')
                    ->tooltip('Kelola akun aplikasi karyawan'),
            ])
            ->toolbarActions([])
            ->emptyStateHeading('Belum ada data karyawan')
            ->emptyStateDescription('Tambahkan mekanik, lalu buatkan akun agar bisa login di aplikasi karyawan.');
    }

    /**
     * @return array<int, TextInput>
     */
    private static function skemaSandi(): array
    {
        return [
            TextInput::make('password')
                ->label('Kata Sandi')
                ->password()
                ->revealable()
                ->required()
                ->minLength(8)
                ->rule('confirmed'),
            TextInput::make('password_confirmation')
                ->label('Ulangi Kata Sandi')
                ->password()
                ->revealable()
                ->required(),
        ];
    }
}
