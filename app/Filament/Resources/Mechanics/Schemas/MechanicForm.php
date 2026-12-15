<?php

namespace App\Filament\Resources\Mechanics\Schemas;

use App\Models\Mechanic;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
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
                        ->required()
                        ->maxLength(20)
                        ->unique(ignoreRecord: true)
                        ->dehydrateStateUsing(fn (?string $state): ?string => $state === null ? null : strtoupper(trim($state)))
                        ->disabled(fn (?Mechanic $record): bool => $record !== null)
                        ->helperText('Dipakai untuk login aplikasi karyawan. Kode tidak bisa diubah setelah dibuat.'),
                    TextInput::make('name')
                        ->label('Nama Lengkap')
                        ->required()
                        ->maxLength(255),
                    Toggle::make('is_registered')
                        ->label('Aktif')
                        ->default(true)
                        ->helperText('Mekanik nonaktif tetap tersimpan untuk data historis, tetapi tidak bisa diberi akun baru.'),
                ])
                ->columns(2),
        ]);
    }
}
