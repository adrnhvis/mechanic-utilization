<?php

namespace App\Filament\Resources\JobBlocks;

use App\Filament\Resources\JobBlocks\Pages\ListJobBlocks;
use App\Filament\Resources\JobBlocks\Pages\ViewJobBlock;
use App\Filament\Resources\JobBlocks\Schemas\JobBlockForm;
use App\Filament\Resources\JobBlocks\Schemas\JobBlockInfolist;
use App\Filament\Resources\JobBlocks\Tables\JobBlocksTable;
use App\Models\JobBlock;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class JobBlockResource extends Resource
{
    protected static ?string $model = JobBlock::class;

    protected static ?string $navigationLabel = 'Blok Pekerjaan';

    protected static ?string $pluralModelLabel = 'Blok Pekerjaan';

    protected static ?string $breadcrumb = 'Blok Pekerjaan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return JobBlockForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return JobBlockInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return JobBlocksTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\WorkLogsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJobBlocks::route('/'),
            'view' => ViewJobBlock::route('/{record}'),
        ];
    }
}
