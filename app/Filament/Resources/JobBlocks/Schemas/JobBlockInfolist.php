<?php

namespace App\Filament\Resources\JobBlocks\Schemas;

use App\Enums\StatusHit;
use App\Enums\VstSource;
use App\Enums\WorkOrderStatus;
use App\Models\JobBlock;
use App\Models\User;
use App\Services\Settings\SettingsRepository;
use App\Support\Format;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class JobBlockInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $defaultVst = (int) app(SettingsRepository::class)->current()->default_vst_minutes;

        return $schema
            ->components([
                Section::make('Ringkasan Blok')
                    ->schema([
                        TextEntry::make('display_job_id')->label('Job ID')->fontFamily('mono'),
                        TextEntry::make('job_block_code')->label('Kode Blok')->fontFamily('mono')->copyable(),
                        TextEntry::make('work_date')->label('Tanggal')->date('d M Y'),
                        TextEntry::make('shift')
                            ->label('Shift')
                            ->badge()
                            ->formatStateUsing(fn (?string $state): string => match ($state) {
                                'morning' => 'S1',
                                'evening' => 'S2',
                                'overnight' => 'S3',
                                default => 'SX',
                            }),
                        TextEntry::make('mechanic.code')
                            ->label('Mekanik')
                            ->formatStateUsing(fn (?string $state, JobBlock $record): string => trim(($state ?? '-').' — '.($record->mechanic?->name ?? ''), ' —')),
                        TextEntry::make('mo_number')->label('MO')->copyable(),
                        TextEntry::make('unit_number')->label('Unit')->placeholder('-'),
                        TextEntry::make('seq')->label('Urutan'),
                        TextEntry::make('entry_count')->label('Jumlah Entri'),
                        TextEntry::make('first_start_at')->label('Mulai')->dateTime('d M Y H:i')->placeholder('-'),
                        TextEntry::make('last_finish_at')->label('Selesai')->dateTime('d M Y H:i')->placeholder('-'),
                        TextEntry::make('total_minutes')
                            ->label('Jam Aktual')
                            ->formatStateUsing(fn (?int $state): string => Format::hours($state)),
                        TextEntry::make('block_status')
                            ->label('Status Blok')
                            ->badge()
                            ->formatStateUsing(fn (mixed $state): string => match ($state instanceof StatusHit ? $state->value : $state) {
                                'done' => 'Done',
                                'pending' => 'Pending',
                                default => '-',
                            }),
                        IconEntry::make('exceeds_shift_limit')
                            ->label('Melebihi Batas Shift')
                            ->boolean(),
                    ])
                    ->columns(3),
                Section::make('VST dan Efisiensi')
                    ->schema([
                        TextEntry::make('vst_efektif')
                            ->label('VST Efektif (jam)')
                            ->state(fn (JobBlock $record): string => Format::hours($record->effectiveVstMinutes($defaultVst))),
                        TextEntry::make('vst_source')
                            ->label('Sumber VST')
                            ->badge()
                            ->state(fn (JobBlock $record): string => $record->vstSource()->value)
                            ->formatStateUsing(fn (string $state): string => VstSource::from($state)->label())
                            ->color(fn (string $state): string => match ($state) {
                                'manual' => 'success',
                                'excel' => 'info',
                                default => 'gray',
                            }),
                        TextEntry::make('efisiensi')
                            ->label('Efisiensi')
                            ->state(fn (JobBlock $record): ?int => Format::ratioBasisPoints($record->effectiveVstMinutes($defaultVst), $record->total_minutes))
                            ->formatStateUsing(fn (?int $state): string => Format::percent($state)),
                        TextEntry::make('vst_excel_minutes')
                            ->label('VST Excel (menit)')
                            ->placeholder('-')
                            ->helperText(fn (JobBlock $record): string => $record->vst_excel_count.' nilai dijumlahkan'),
                        TextEntry::make('vst_manual_minutes')->label('VST Manual (menit)')->placeholder('-'),
                        TextEntry::make('vst_manual_by')
                            ->label('Diubah Oleh')
                            ->placeholder('-')
                            ->formatStateUsing(fn ($state, JobBlock $record): string => $record->vst_manual_by !== null
                                ? (string) User::query()->whereKey($record->vst_manual_by)->value('name')
                                : '-'),
                        TextEntry::make('vst_manual_at')->label('Diubah Pada')->dateTime('d M Y H:i')->placeholder('-'),
                    ])
                    ->columns(3),
                Section::make('MO Induk')
                    ->schema([
                        TextEntry::make('workOrder.current_status')
                            ->label('Status Terkini MO')
                            ->badge()
                            ->placeholder('Belum ada status')
                            ->formatStateUsing(fn (mixed $state): string => $state instanceof WorkOrderStatus ? $state->label() : (string) $state),
                        TextEntry::make('workOrder.current_pending_reason')
                            ->label('Alasan Pending')
                            ->placeholder('-')
                            ->formatStateUsing(fn (mixed $state): string => $state?->label() ?? '-'),
                        TextEntry::make('workOrder.total_minutes')
                            ->label('Total Jam MO')
                            ->formatStateUsing(fn (?int $state): string => Format::hours($state)),
                        TextEntry::make('workOrder.block_count')->label('Jumlah Blok')->placeholder('-'),
                        TextEntry::make('workOrder.mechanic_count')->label('Jumlah Mekanik')->placeholder('-'),
                        TextEntry::make('workOrder.entry_count')->label('Jumlah Entri')->placeholder('-'),
                        TextEntry::make('workOrder.first_work_date')->label('Mulai Dikerjakan')->date('d M Y')->placeholder('-'),
                        TextEntry::make('workOrder.last_work_date')->label('Terakhir Dikerjakan')->date('d M Y')->placeholder('-'),
                    ])
                    ->columns(4),
            ]);
    }
}
