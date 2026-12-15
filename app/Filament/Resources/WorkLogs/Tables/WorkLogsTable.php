<?php

namespace App\Filament\Resources\WorkLogs\Tables;

use App\Models\WorkLog;
use App\Services\Blocks\ManualWorkLogService;
use App\Support\Format;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Daftar entri input kerja manual. Hanya baris dari import ber-source manual yang tampil
 * (lihat WorkLogResource::getEloquentQuery), sehingga data Excel tetap read-only.
 */
class WorkLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('work_date', 'desc')
            ->paginated([25, 50])
            ->columns([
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
                    ->description(fn (WorkLog $record): ?string => $record->mechanic?->name)
                    ->searchable(),
                TextColumn::make('mo_number')->label('MO')->searchable(),
                TextColumn::make('unit_number')->label('Unit')->searchable()->placeholder('-'),
                TextColumn::make('description')->label('Deskripsi')->limit(50)->wrap(),
                TextColumn::make('start_minute')
                    ->label('Mulai')
                    ->formatStateUsing(fn (?int $state): string => self::time($state)),
                TextColumn::make('finish_minute')
                    ->label('Selesai')
                    ->formatStateUsing(fn (?int $state): string => self::time($state)),
                TextColumn::make('duration_minutes')
                    ->label('Durasi')
                    ->formatStateUsing(fn (?int $state): string => Format::hours($state)),
                TextColumn::make('vst_raw_minutes')
                    ->label('VST (jam)')
                    ->formatStateUsing(fn (?int $state): string => Format::hours($state)),
            ])
            ->filters([
                Filter::make('tanggal_spesifik')
                    ->label('Tanggal spesifik')
                    ->schema([
                        DatePicker::make('work_date')->label('Tanggal'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => filled($data['work_date'] ?? null)
                        ? $query->whereDate('work_date', $data['work_date'])
                        : $query),
                SelectFilter::make('mechanic_id')
                    ->label('Mekanik')
                    ->relationship('mechanic', 'code')
                    ->searchable(),
                SelectFilter::make('shift')
                    ->label('Shift')
                    ->options(['morning' => 'S1', 'evening' => 'S2', 'overnight' => 'S3']),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('hapus')
                    ->label('Hapus')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Hapus entri kerja?')
                    ->modalDescription('Blok, status MO, anomali, dan beban kerja bulan ini akan dihitung ulang.')
                    ->action(function (WorkLog $record): void {
                        app(ManualWorkLogService::class)->delete($record);

                        Notification::make()->title('Entri kerja dihapus')->success()->send();
                    }),
            ])
            ->toolbarActions([])
            ->emptyStateHeading('Belum ada input kerja manual')
            ->emptyStateDescription('Tambahkan entri pertama. Data Excel lama tetap tersedia lewat menu Import Excel.');
    }

    private static function time(?int $minutes): string
    {
        if ($minutes === null) {
            return '-';
        }

        return sprintf('%02d:%02d', intdiv($minutes, 60) % 24, $minutes % 60);
    }
}
