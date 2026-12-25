<?php

namespace App\Filament\Resources\ClusteringRuns\Tables;

use App\Enums\AnalysisUnit;
use App\Enums\ClusteringEngine;
use App\Enums\RunStatus;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ClusteringRunsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->paginated([20])
            ->emptyStateHeading('Belum ada run.')
            ->emptyStateDescription('Jalankan analisis dari halaman K-Means Clustering.')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('user.name')->label('Oleh')->placeholder('-'),
                TextColumn::make('rentang')
                    ->label('Rentang')
                    ->state(fn ($record): string => $record->date_from->translatedFormat('j M').' – '.$record->date_to->translatedFormat('j M Y')),
                TextColumn::make('unit')->label('Unit')->formatStateUsing(fn (AnalysisUnit $state): string => $state->label()),
                TextColumn::make('engine')
                    ->label('Mesin')
                    ->badge()
                    ->formatStateUsing(fn (ClusteringEngine $state): string => $state === ClusteringEngine::Php ? 'PHP' : 'Python (arsip)')
                    ->color(fn (ClusteringEngine $state): string => $state === ClusteringEngine::Php ? 'info' : 'gray'),
                TextColumn::make('n_points')->label('n')->placeholder('-'),
                TextColumn::make('selected_k')->label('k')->placeholder('-'),
                TextColumn::make('silhouette')
                    ->label('Silhouette')
                    ->formatStateUsing(fn ($state): string => $state === null ? '-' : number_format((float) $state, 3, ',', ''))
                    ->badge(fn ($record): bool => $record->quality_flag === 'weak')
                    ->color(fn ($record): string => $record->quality_flag === 'weak' ? 'warning' : 'gray')
                    ->description(fn ($record): ?string => $record->quality_flag === 'weak' ? 'lemah' : null),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (RunStatus $state): string => $state->label()),
                TextColumn::make('duration_ms')
                    ->label('Durasi')
                    ->formatStateUsing(fn ($state): string => $state === null ? '-' : round($state / 1000, 1).' detik'),
            ])
            ->recordActions([
                ViewAction::make()->label('Lihat'),
            ]);
    }
}
