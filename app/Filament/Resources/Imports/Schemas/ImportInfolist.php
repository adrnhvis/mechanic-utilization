<?php

namespace App\Filament\Resources\Imports\Schemas;

use App\Enums\ImportSource;
use App\Enums\ImportStatus;
use App\Models\Import;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ImportInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Ringkasan Import')
                    ->schema([
                        TextEntry::make('original_filename')->label('Nama File')->copyable(),
                        TextEntry::make('period_month')
                            ->label('Periode')
                            ->formatStateUsing(fn ($state, Import $record): string => (ImportForm::bulan()[$state] ?? '').' '.$record->period_year),
                        TextEntry::make('status')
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
                        IconEntry::make('is_active')->label('Aktif')->boolean(),
                        TextEntry::make('source')
                            ->label('Sumber')
                            ->badge()
                            ->formatStateUsing(fn (ImportSource $state): string => $state->label())
                            ->color(fn (ImportSource $state): string => $state->color()),
                        TextEntry::make('user.name')->label('Diunggah Oleh')->placeholder('-'),
                        TextEntry::make('created_at')->label('Diunggah Pada')->dateTime('d M Y H:i'),
                        TextEntry::make('started_at')->label('Mulai Diproses')->dateTime('d M Y H:i')->placeholder('-'),
                        TextEntry::make('finished_at')->label('Selesai Diproses')->dateTime('d M Y H:i')->placeholder('-'),
                        TextEntry::make('duration_ms')
                            ->label('Durasi')
                            ->formatStateUsing(fn (?int $state): string => $state !== null ? number_format($state / 1000, 1, ',', '.').' dtk' : '-')
                            ->placeholder('-'),
                    ])
                    ->columns(3),
                Section::make('Hasil Impor')
                    ->schema([
                        TextEntry::make('sheets_read')->label('Sheet Dibaca')->placeholder('0'),
                        TextEntry::make('rows_read')->label('Baris Dibaca')->placeholder('0'),
                        TextEntry::make('work_logs_created')->label('Work Log')->placeholder('0'),
                        TextEntry::make('blocks_created')->label('Blok')->placeholder('0'),
                        TextEntry::make('anomaly_count')->label('Anomali')->placeholder('0'),
                    ])
                    ->columns(5),
                Section::make('Peringatan')
                    ->visible(fn (Import $record): bool => ! empty($record->warnings))
                    ->schema([
                        TextEntry::make('warnings')
                            ->label('Daftar Peringatan')
                            ->hiddenLabel()
                            ->listWithLineBreaks()
                            ->bulleted(),
                    ]),
                Section::make('Galat')
                    ->visible(fn (Import $record): bool => filled($record->error_message))
                    ->schema([
                        TextEntry::make('error_message')->label('Pesan Galat')->hiddenLabel(),
                    ]),
            ]);
    }
}
