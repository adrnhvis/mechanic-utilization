<?php

namespace App\Filament\Resources\JobBlocks\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Log kerja satu blok (FEAT-05 bagian c). Read-only: work log hanya berasal dari import.
 */
class WorkLogsRelationManager extends RelationManager
{
    protected static string $relationship = 'workLogs';

    protected static ?string $title = 'Log Kerja';

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('excel_row')
            ->paginated(false)
            ->columns([
                TextColumn::make('sheet_name')->label('Sheet'),
                TextColumn::make('excel_row')->label('Baris Excel'),
                TextColumn::make('start_minute')
                    ->label('Mulai')
                    ->formatStateUsing(fn (?int $state): string => $state === null ? '—' : sprintf('%02d:%02d', intdiv($state, 60) % 24, $state % 60)),
                TextColumn::make('finish_minute')
                    ->label('Selesai')
                    ->formatStateUsing(fn (?int $state): string => $state === null ? '—' : sprintf('%02d:%02d', intdiv($state, 60) % 24, $state % 60)),
                TextColumn::make('duration_minutes')
                    ->label('Jam')
                    ->formatStateUsing(fn (?int $state): string => number_format(($state ?? 0) / 60, 2, ',', '.')),
                TextColumn::make('description')->label('Deskripsi')->wrap(),
                TextColumn::make('carried_fields')
                    ->label('Terbawa dari baris atas')
                    ->formatStateUsing(fn (?array $state): string => $state ? implode(', ', $state) : '—')
                    ->color('gray')
                    ->italic(),
            ])
            ->headerActions([])
            ->recordActions([])
            ->toolbarActions([]);
    }

    protected function canCreate(): bool
    {
        return false;
    }

    protected function canEdit(Model $record): bool
    {
        return false;
    }

    protected function canDelete(Model $record): bool
    {
        return false;
    }
}
