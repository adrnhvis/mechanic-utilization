<?php

namespace App\Filament\Resources\ClusteringRuns;

use App\Filament\Resources\ClusteringRuns\Pages\ListClusteringRuns;
use App\Filament\Resources\ClusteringRuns\Pages\ViewClusteringRun;
use App\Filament\Resources\ClusteringRuns\Tables\ClusteringRunsTable;
use App\Models\ClusteringRun;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Hasil Analisis K-Means (FEAT-10). Read-only: run dibuat dari halaman K-Means Clustering (FEAT-09).
 */
class ClusteringRunResource extends Resource
{
    protected static ?string $model = ClusteringRun::class;

    protected static ?string $navigationLabel = 'Hasil Analisis';

    protected static ?string $modelLabel = 'Run';

    protected static string|UnitEnum|null $navigationGroup = 'Artificial Intelligence';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = 2;

    public static function table(Table $table): Table
    {
        return ClusteringRunsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ResultsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClusteringRuns::route('/'),
            'view' => ViewClusteringRun::route('/{record}'),
        ];
    }
}
