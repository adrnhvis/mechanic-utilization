<?php

namespace App\Filament\Resources\Imports\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ImportForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Unggah Daily Report')
                ->schema([
                    FileUpload::make('berkas')
                        ->label('Berkas Daily Report (.xlsx)')
                        ->disk('local')
                        ->directory('imports/tmp')
                        ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                        ->maxSize(20480)
                        ->required(),
                    Select::make('period_month')
                        ->label('Bulan')
                        ->options(self::bulan())
                        ->required(),
                    Select::make('period_year')
                        ->label('Tahun')
                        ->options(fn (): array => array_combine(
                            range((int) now()->year - 2, (int) now()->year + 1),
                            range((int) now()->year - 2, (int) now()->year + 1),
                        ))
                        ->required(),
                ])
                ->columns(3),
        ]);
    }

    /**
     * @return array<int, string>
     */
    public static function bulan(): array
    {
        return [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
    }
}
