<?php

namespace App\Filament\Resources\Imports\Tables;

use App\Enums\ImportStatus;
use App\Filament\Resources\Imports\Schemas\ImportForm;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ImportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->paginated([25])
            ->columns([
                TextColumn::make('created_at')->label('Diunggah')->dateTime('d M Y H:i'),
                TextColumn::make('original_filename')->label('Nama File')->searchable(),
                TextColumn::make('period_month')
                    ->label('Periode')
                    ->formatStateUsing(fn ($state, $record): string => (ImportForm::bulan()[$state] ?? '').' '.$record->period_year),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (ImportStatus $state): string => $state->label())
                    ->color(fn (ImportStatus $state): string => match ($state) {
                        ImportStatus::Queued => 'gray',
                        ImportStatus::Processing => 'info',
                        ImportStatus::Completed => 'success',
                        ImportStatus::CompletedWithWarnings => 'warning',
                        ImportStatus::Failed => 'danger',
                    }),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
                TextColumn::make('sheets_read')->label('Sheet'),
                TextColumn::make('rows_read')->label('Baris'),
                TextColumn::make('work_logs_created')->label('Work Log'),
                TextColumn::make('blocks_created')->label('Blok'),
                TextColumn::make('anomaly_count')->label('Anomali'),
                TextColumn::make('duration_ms')->label('Durasi')->formatStateUsing(fn ($state): string => $state ? number_format($state / 1000, 1, ',', '.').' dtk' : '—'),
            ])
            ->emptyStateHeading('Belum ada import. Unggah Daily Report pertama Anda.')
            ->recordActions([])
            ->toolbarActions([]);
    }
}
