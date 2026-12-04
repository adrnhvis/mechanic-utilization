<?php

namespace App\Filament\Resources\ClusteringRuns\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Hasil per periode satu run (FEAT-10 bagian c, komponen 4). Read-only: hasil hanya berasal dari run.
 */
class ResultsRelationManager extends RelationManager
{
    protected static string $relationship = 'results';

    protected static ?string $title = 'Hasil per Periode';

    public function table(Table $table): Table
    {
        $fitur = $this->getOwnerRecord()->used_features ?? [];

        $kolomFitur = [];
        foreach ($fitur as $i => $nama) {
            $kolomFitur[] = TextColumn::make("fitur_{$i}")
                ->label($nama)
                ->getStateUsing(fn (Model $record): ?float => $record->feature_values[$i] ?? null)
                ->numeric(decimalPlaces: 2, decimalSeparator: ',', thousandsSeparator: '.');
        }

        return $table
            ->defaultSort('period_key')
            ->paginated([25, 50, 100])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('centroid'))
            ->columns([
                TextColumn::make('period_key')->label('Periode')->searchable(),
                TextColumn::make('label')
                    ->label('Label')
                    ->getStateUsing(fn (Model $record): string => $record->centroid->label->label())
                    ->badge()
                    ->color(fn (Model $record): string => $record->centroid->label->color()),
                ...$kolomFitur,
                TextColumn::make('silhouette_sample')
                    ->label('Silhouette sampel')
                    ->numeric(decimalPlaces: 3, decimalSeparator: ',', thousandsSeparator: '.'),
                TextColumn::make('distance_to_centroid')
                    ->label('Jarak')
                    ->numeric(decimalPlaces: 3, decimalSeparator: ',', thousandsSeparator: '.'),
                IconColumn::make('is_censored')->label('Tersensor')->boolean(),
                IconColumn::make('is_outlier')->label('Outlier')->boolean(),
            ])
            ->filters([
                SelectFilter::make('label')
                    ->label('Label')
                    ->options(fn (): array => $this->getOwnerRecord()
                        ->centroids()
                        ->orderBy('label_rank')
                        ->get()
                        ->mapWithKeys(fn ($c): array => [$c->label->value => $c->label->label()])
                        ->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, string $nilai): Builder => $q->whereHas('centroid', fn (Builder $c) => $c->where('label', $nilai)),
                    )),
                TernaryFilter::make('is_censored')->label('Tersensor'),
                TernaryFilter::make('is_outlier')->label('Outlier'),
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
