<?php

namespace App\Filament\Resources\JobBlocks\Tables;

use App\Enums\StatusHit;
use App\Enums\VstSource;
use App\Models\JobBlock;
use App\Services\Blocks\VstEditor;
use App\Services\Settings\SettingsRepository;
use App\Support\Format;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class JobBlocksTable
{
    public static function configure(Table $table): Table
    {
        $defaultVst = (int) app(SettingsRepository::class)->current()->default_vst_minutes;

        return $table
            ->defaultSort('work_date', 'desc')
            ->paginated([50])
            ->columns([
                TextColumn::make('display_job_id')->label('Job ID')->searchable()->fontFamily('mono'),
                TextColumn::make('work_date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('shift')
                    ->label('Shift')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'morning' => 'S1',
                        'evening' => 'S2',
                        'overnight' => 'S3',
                        default => 'SX',
                    }),
                TextColumn::make('mechanic.code')
                    ->label('Mekanik')
                    ->description(fn (JobBlock $record): ?string => $record->mechanic?->name),
                TextColumn::make('mo_number')->label('MO')->searchable(),
                TextColumn::make('unit_number')->label('Unit')->searchable(),
                TextColumn::make('total_minutes')
                    ->label('Jam Aktual')
                    ->formatStateUsing(fn (?int $state): string => Format::hours($state)),
                TextColumn::make('vst_efektif')
                    ->label('VST (jam)')
                    ->state(fn (JobBlock $record): int => $record->effectiveVstMinutes($defaultVst))
                    ->formatStateUsing(fn (int $state): string => Format::hours($state)),
                TextColumn::make('vst_source')
                    ->label('Sumber VST')
                    ->badge()
                    ->state(fn (JobBlock $record): string => $record->vstSource()->value)
                    ->formatStateUsing(fn (string $state): string => VstSource::from($state)->label())
                    ->color(fn (string $state): string => match ($state) {
                        'manual' => 'success',
                        'excel' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('efisiensi')
                    ->label('Efisiensi')
                    ->state(fn (JobBlock $record): ?int => Format::ratioBasisPoints($record->effectiveVstMinutes($defaultVst), $record->total_minutes))
                    ->formatStateUsing(fn (?int $state): string => Format::percent($state)),
                TextColumn::make('block_status')
                    ->label('Status Blok')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => match ($state instanceof StatusHit ? $state->value : $state) {
                        'done' => 'Done',
                        'pending' => 'Pending',
                        default => '—',
                    }),
                IconColumn::make('exceeds_shift_limit')
                    ->label('> Batas Shift')
                    ->boolean()
                    ->trueIcon('heroicon-o-exclamation-triangle')
                    ->falseIcon(null),
            ])
            ->filters([
                Filter::make('tanggal_spesifik')
                    ->label('Tanggal spesifik')
                    ->schema([
                        DatePicker::make('work_date')->label('Tanggal'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $data['work_date'] ?? null
                        ? $query->whereDate('work_date', $data['work_date'])
                        : $query),
                SelectFilter::make('mechanic_id')
                    ->label('Mekanik')
                    ->relationship('mechanic', 'code')
                    ->searchable(),
                SelectFilter::make('shift')
                    ->label('Shift')
                    ->options(['morning' => 'S1', 'evening' => 'S2', 'overnight' => 'S3']),
                Filter::make('exceeds_shift_limit')
                    ->label('Melebihi batas shift saja')
                    ->query(fn (Builder $query): Builder => $query->where('exceeds_shift_limit', true)),
            ])
            ->recordActions([
                Action::make('editVst')
                    ->label('Edit VST')
                    ->icon('heroicon-o-pencil-square')
                    ->schema([
                        TextInput::make('hours')
                            ->label('VST (jam)')
                            ->helperText('Angka 0,1 sampai 99,9. Koma atau titik diterima.')
                            ->required()
                            ->default(fn (JobBlock $record): ?string => $record->vst_manual_minutes !== null
                                ? number_format($record->vst_manual_minutes / 60, 2, ',', '')
                                : null),
                    ])
                    ->action(function (JobBlock $record, array $data): void {
                        try {
                            app(VstEditor::class)->set($record, (string) $data['hours'], auth()->user());
                            Notification::make()->title('VST disimpan')->success()->send();
                        } catch (\InvalidArgumentException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('resetVst')
                    ->label('Reset VST')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('gray')
                    ->visible(fn (JobBlock $record): bool => $record->vst_manual_minutes !== null)
                    ->requiresConfirmation()
                    ->action(function (JobBlock $record): void {
                        app(VstEditor::class)->reset($record, auth()->user());
                        Notification::make()->title('VST dikembalikan ke Excel atau Default')->success()->send();
                    }),
            ]);
    }
}
