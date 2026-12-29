<?php

namespace App\Filament\Resources\Mechanics\Schemas;

use App\Models\Mechanic;
use App\Services\Employees\MechanicCodeGenerator;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class MechanicForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data Mekanik')
                ->schema([
                    TextInput::make('code')
                        ->label('Kode Mekanik')
                        ->required(fn (?Mechanic $record): bool => $record !== null)
                        ->maxLength(MechanicCodeGenerator::MAX_LENGTH)
                        ->unique(ignoreRecord: true)
                        ->dehydrateStateUsing(fn (?string $state): ?string => $state === null ? null : strtoupper(trim($state)))
                        ->disabled(fn (?Mechanic $record): bool => $record !== null)
                        ->placeholder('Otomatis dari nama')
                        ->helperText(fn (?Mechanic $record): string => $record !== null
                            ? 'Dipakai untuk login aplikasi karyawan. Kode tidak bisa diubah setelah dibuat.'
                            : 'Kosongkan untuk dibuat otomatis dari inisial nama, misalnya Budi Santoso → BS. Bisa diisi manual sebelum disimpan.'),
                    TextInput::make('name')
                        ->label('Nama Lengkap')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (?string $state, Get $get, Set $set, ?Mechanic $record): void {
                            if ($record !== null || blank($state) || filled($get('code'))) {
                                return;
                            }

                            $set('code', app(MechanicCodeGenerator::class)->generate($state));
                        }),
                    Toggle::make('is_registered')
                        ->label('Aktif')
                        ->default(true)
                        ->helperText('Mekanik nonaktif tetap tersimpan untuk data historis, tetapi tidak bisa diberi akun baru.'),
                ])
                ->columns(2),
            Section::make('Akun Mobile (Opsional)')
                ->description('Buat akun aplikasi karyawan sekarang. Karyawan login memakai kode mekanik dan kata sandi ini.')
                ->visible(fn (?Mechanic $record): bool => $record === null || $record->user === null)
                ->schema([
                    Toggle::make('buat_akun')
                        ->label('Buat akun mobile')
                        ->default(false)
                        ->live()
                        ->helperText('Jika aktif, akun langsung dibuat setelah data mekanik disimpan.'),
                    TextInput::make('password')
                        ->label('Kata Sandi')
                        ->password()
                        ->revealable()
                        ->minLength(8)
                        ->rule('confirmed')
                        ->required(fn ($get): bool => (bool) $get('buat_akun'))
                        ->visible(fn ($get): bool => (bool) $get('buat_akun')),
                    TextInput::make('password_confirmation')
                        ->label('Ulangi Kata Sandi')
                        ->password()
                        ->revealable()
                        ->required(fn ($get): bool => (bool) $get('buat_akun'))
                        ->visible(fn ($get): bool => (bool) $get('buat_akun')),
                ])
                ->columns(2),
        ]);
    }
}
