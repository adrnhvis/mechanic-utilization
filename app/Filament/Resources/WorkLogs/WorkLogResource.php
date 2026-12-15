<?php

namespace App\Filament\Resources\WorkLogs;

use App\Enums\ImportSource;
use App\Filament\Resources\WorkLogs\Pages\CreateWorkLog;
use App\Filament\Resources\WorkLogs\Pages\EditWorkLog;
use App\Filament\Resources\WorkLogs\Pages\ListWorkLogs;
use App\Filament\Resources\WorkLogs\Schemas\WorkLogForm;
use App\Filament\Resources\WorkLogs\Tables\WorkLogsTable;
use App\Models\WorkLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Input Kerja (manual). Hanya menampilkan work log yang berasal dari import manual,
 * sehingga data Excel di Job Summary tetap read-only. Simpan/ubah/hapus selalu
 * membangun ulang agregat lewat ManualWorkLogService.
 */
class WorkLogResource extends Resource
{
    protected static ?string $model = WorkLog::class;

    protected static ?string $navigationLabel = 'Input Kerja';

    protected static ?string $modelLabel = 'Entri Kerja';

    protected static ?string $pluralModelLabel = 'Input Kerja';

    protected static string|UnitEnum|null $navigationGroup = 'Data Management';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return WorkLogForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WorkLogsTable::configure($table);
    }

    /**
     * Hanya entri manual yang boleh tampil dan diedit di halaman ini.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('import', fn (Builder $query): Builder => $query->where('source', ImportSource::Manual->value));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWorkLogs::route('/'),
            'create' => CreateWorkLog::route('/create'),
            'edit' => EditWorkLog::route('/{record}/edit'),
        ];
    }
}
