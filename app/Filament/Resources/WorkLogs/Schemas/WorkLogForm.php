<?php

namespace App\Filament\Resources\WorkLogs\Schemas;

use App\Enums\ImportSource;
use App\Models\Import;
use App\Models\WorkLog;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

/**
 * Form input kerja manual. Satu entri adalah satu aktivitas; blok pekerjaan dibentuk
 * otomatis oleh ManualWorkLogService dari kombinasi tanggal, shift, mekanik, dan MO.
 */
class WorkLogForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Pekerjaan')
                ->description('Blok pekerjaan dibentuk otomatis dari tanggal + shift + mekanik + MO yang sama.')
                ->schema([
                    DatePicker::make('work_date')
                        ->label('Tanggal')
                        ->required()
                        ->live()
                        ->default(fn (): string => now()->toDateString()),
                    Select::make('shift')
                        ->label('Shift')
                        ->options([
                            'morning' => 'S1 - Pagi',
                            'evening' => 'S2 - Sore',
                            'overnight' => 'S3 - Malam',
                        ])
                        ->required()
                        ->default('morning'),
                    Select::make('mechanic_id')
                        ->label('Mekanik')
                        ->relationship(
                            name: 'mechanic',
                            titleAttribute: 'code',
                            modifyQueryUsing: fn (Builder $query): Builder => $query->where('is_registered', true),
                        )
                        ->getOptionLabelFromRecordUsing(fn ($record): string => trim($record->code.' - '.$record->name, ' -'))
                        ->searchable(['code', 'name'])
                        ->required(),
                    TextInput::make('mo_number')
                        ->label('Nomor MO')
                        ->required()
                        ->maxLength(255)
                        ->helperText('Wajib: log tanpa MO tidak membentuk blok pekerjaan.'),
                    TextInput::make('unit_number')
                        ->label('Nomor Unit')
                        ->maxLength(255),
                    TextInput::make('job_category')
                        ->label('Kategori Pekerjaan')
                        ->maxLength(255),
                    TextInput::make('function_group')
                        ->label('Function Group')
                        ->maxLength(255),
                    TextEntry::make('peringatan_excel')
                        ->hiddenLabel()
                        ->columnSpanFull()
                        ->color('warning')
                        ->state(fn (Get $get): ?string => self::excelWarning($get('work_date')))
                        ->visible(fn (Get $get): bool => self::excelWarning($get('work_date')) !== null),
                ])
                ->columns([
                    'default' => 1,
                    'md' => 2,
                ]),
            Section::make('Uraian dan Waktu')
                ->schema([
                    Textarea::make('description')
                        ->label('Deskripsi')
                        ->rows(3)
                        ->maxLength(2000)
                        ->columnSpanFull(),
                    Textarea::make('remarks')
                        ->label('Remarks')
                        ->rows(2)
                        ->maxLength(2000)
                        ->columnSpanFull(),
                    TimePicker::make('start')
                        ->label('Jam Mulai')
                        ->seconds(false)
                        ->formatStateUsing(fn (?WorkLog $record): ?string => self::minutesToTime($record?->start_minute)),
                    TimePicker::make('finish')
                        ->label('Jam Selesai')
                        ->seconds(false)
                        ->formatStateUsing(fn (?WorkLog $record): ?string => self::minutesToTime($record?->finish_minute)),
                    TextInput::make('vst')
                        ->label('VST (jam)')
                        ->inputMode('decimal')
                        ->mutateStateForValidationUsing(fn (mixed $state): mixed => is_string($state) ? str_replace(',', '.', $state) : $state)
                        ->rules(['nullable', 'numeric', 'min:0', 'max:99.9'])
                        ->formatStateUsing(fn (?WorkLog $record): ?string => $record?->vst_raw_minutes !== null
                            ? number_format($record->vst_raw_minutes / 60, 2, ',', '')
                            : null)
                        ->helperText('Koma atau titik diterima, mis. 2,5.'),
                ])
                ->columns([
                    'default' => 1,
                    'md' => 2,
                ]),
        ]);
    }

    private static function minutesToTime(?int $minutes): ?string
    {
        if ($minutes === null) {
            return null;
        }

        return sprintf('%02d:%02d', intdiv($minutes, 60) % 24, $minutes % 60);
    }

    /**
     * Peringatan "satu dataset per bulan": menyimpan entri manual akan menggantikan dataset Excel aktif.
     */
    private static function excelWarning(mixed $tanggal): ?string
    {
        if (blank($tanggal)) {
            return null;
        }

        $bulan = CarbonImmutable::parse($tanggal);
        $adaExcel = Import::query()
            ->where('period_year', $bulan->year)
            ->where('period_month', $bulan->month)
            ->where('source', ImportSource::Excel->value)
            ->where('is_active', true)
            ->exists();

        return $adaExcel
            ? 'Bulan ini sudah punya data Excel aktif. Menyimpan input manual akan menggantikan dataset Excel bulan ini.'
            : null;
    }
}
