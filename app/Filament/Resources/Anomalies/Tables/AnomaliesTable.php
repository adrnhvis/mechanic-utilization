<?php

namespace App\Filament\Resources\Anomalies\Tables;

use App\Enums\AnomalyCode;
use App\Enums\Severity;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AnomaliesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('work_date', 'desc')
            ->paginated([50])
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => AnomalyCode::from($state instanceof AnomalyCode ? $state->value : $state)->label()),
                TextColumn::make('severity')
                    ->label('Severity')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => ($state instanceof Severity ? $state : Severity::from($state))->label())
                    ->color(fn (mixed $state): string => ($state instanceof Severity ? $state : Severity::from($state)) === Severity::Error ? 'danger' : 'warning'),
                TextColumn::make('work_date')->label('Tanggal')->date('d M Y')->placeholder('-')->sortable(),
                TextColumn::make('sheet_name')->label('Sheet')->placeholder('-'),
                TextColumn::make('excel_row')->label('Baris Excel')->placeholder('-'),
                TextColumn::make('mechanic.code')->label('Mekanik')->placeholder('-'),
                TextColumn::make('message')->label('Pesan')->wrap(),
                TextColumn::make('jobBlock.display_job_id')->label('Blok')->placeholder('-'),
                TextColumn::make('import.original_filename')->label('Import')->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('code')
                    ->label('Kode')
                    ->options(collect(AnomalyCode::cases())->mapWithKeys(fn (AnomalyCode $c): array => [$c->value => $c->label()])->all())
                    ->multiple(),
                SelectFilter::make('severity')
                    ->label('Severity')
                    ->options(collect(Severity::cases())->mapWithKeys(fn (Severity $s): array => [$s->value => $s->label()])->all()),
                Filter::make('periode')
                    ->label('Periode')
                    ->schema([
                        TextInput::make('tahun')->numeric(),
                        TextInput::make('bulan')->numeric()->minValue(1)->maxValue(12),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['tahun'] ?? null, fn (Builder $q, $tahun) => $q->whereYear('work_date', $tahun))
                            ->when($data['bulan'] ?? null, fn (Builder $q, $bulan) => $q->whereMonth('work_date', $bulan));
                    }),
                SelectFilter::make('import')
                    ->label('Import')
                    ->relationship('import', 'original_filename'),
                TernaryFilter::make('termasuk_nonaktif')
                    ->label('Termasuk import non-aktif')
                    ->placeholder('Hanya import aktif')
                    ->trueLabel('Termasuk import non-aktif')
                    ->falseLabel('Hanya import aktif')
                    ->queries(
                        true: fn (Builder $query) => $query,
                        false: fn (Builder $query) => $query->whereHas('import', fn (Builder $q) => $q->where('is_active', true)),
                        blank: fn (Builder $query) => $query->whereHas('import', fn (Builder $q) => $q->where('is_active', true)),
                    ),
            ])
            ->recordActions([])
            ->toolbarActions([])
            ->emptyStateHeading('Tidak ada anomali untuk filter ini.')
            ->emptyStateIcon('heroicon-o-check-circle');
    }
}
