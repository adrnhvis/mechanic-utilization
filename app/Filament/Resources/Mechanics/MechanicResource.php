<?php

namespace App\Filament\Resources\Mechanics;

use App\Filament\Resources\Mechanics\Pages\CreateMechanic;
use App\Filament\Resources\Mechanics\Pages\EditMechanic;
use App\Filament\Resources\Mechanics\Pages\ListMechanics;
use App\Filament\Resources\Mechanics\Schemas\MechanicForm;
use App\Filament\Resources\Mechanics\Tables\MechanicsTable;
use App\Models\Mechanic;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Karyawan (mekanik) dan akun aplikasi mobile-nya. Akun karyawan tidak bisa masuk panel web.
 */
class MechanicResource extends Resource
{
    protected static ?string $model = Mechanic::class;

    protected static ?string $navigationLabel = 'Karyawan';

    protected static ?string $modelLabel = 'Karyawan';

    protected static ?string $pluralModelLabel = 'Karyawan';

    protected static string|UnitEnum|null $navigationGroup = 'Data Management';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return MechanicForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MechanicsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with('user')
            ->withCount(['jobBlocks as bulan_ini_count' => fn (Builder $query): Builder => $query
                ->where('period_year', now()->year)
                ->where('period_month', now()->month)]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMechanics::route('/'),
            'create' => CreateMechanic::route('/create'),
            'edit' => EditMechanic::route('/{record}/edit'),
        ];
    }
}
