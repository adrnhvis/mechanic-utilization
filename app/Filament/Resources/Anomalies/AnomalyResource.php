<?php

namespace App\Filament\Resources\Anomalies;

use App\Filament\Resources\Anomalies\Pages\ListAnomalies;
use App\Filament\Resources\Anomalies\Tables\AnomaliesTable;
use App\Models\Anomaly;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Anomali Data (FEAT-06). Read-only: anomali dibentuk oleh import, tidak diedit manual.
 */
class AnomalyResource extends Resource
{
    protected static ?string $model = Anomaly::class;

    protected static ?string $navigationLabel = 'Anomali Data';

    protected static ?string $modelLabel = 'Anomali';

    protected static string|UnitEnum|null $navigationGroup = 'Data Management';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static ?int $navigationSort = 3;

    public static function table(Table $table): Table
    {
        return AnomaliesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAnomalies::route('/'),
        ];
    }

    /**
     * Membentuk URL halaman Anomali Data dengan filter (FEAT-06 bagian c). Satu-satunya tempat format query string.
     */
    public static function urlFor(?string $code = null, ?int $year = null, ?int $month = null, ?int $importId = null): string
    {
        $query = [];

        if ($code !== null) {
            $query['tableFilters'] = ['code' => ['values' => [$code]]];
        }
        if ($year !== null) {
            $query['tableFilters']['periode']['tahun'] = $year;
        }
        if ($month !== null) {
            $query['tableFilters']['periode']['bulan'] = $month;
        }
        if ($importId !== null) {
            $query['tableFilters']['import']['value'] = $importId;
        }

        return static::getUrl('index').($query === [] ? '' : '?'.http_build_query($query));
    }
}
