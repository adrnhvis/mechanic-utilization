<?php

namespace App\Filament\Pages;

use App\Enums\DayBasis;
use App\Models\Setting;
use App\Services\Settings\SettingsRepository;
use App\Services\Settings\SettingsUpdater;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use UnitEnum;

class ContractSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|UnitEnum|null $navigationGroup = 'Data Management';

    protected static ?string $navigationLabel = 'Asumsi Kontrak';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.contract-settings';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $setting = app(SettingsRepository::class)->current();

        $this->form->fill([
            'weekly_fee_rupiah' => $setting->weekly_fee_rupiah,
            'mechanics_per_shift' => $setting->mechanics_per_shift,
            'hours_per_shift' => $setting->minutes_per_shift / 60,
            'shifts_per_day' => $setting->shifts_per_day,
            'days_per_week' => $setting->days_per_week,
            'default_vst_hours' => $setting->default_vst_minutes / 60,
            'ts_standard_hours' => $setting->ts_standard_minutes / 60,
            'target_utilization_percent' => $setting->target_utilization_bp / 100,
            'day_basis' => $setting->day_basis->value,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Parameter Kontrak')->schema([
                TextInput::make('weekly_fee_rupiah')->label('Fee kontrak per minggu (Rp)')->numeric()->minValue(1)->required()->live(),
                TextInput::make('mechanics_per_shift')->label('Mekanik per shift')->integer()->minValue(1)->maxValue(20)->required()->live(),
                TextInput::make('hours_per_shift')
                    ->label('Jam per shift (juga batas maks. jam mekanik/shift)')
                    ->numeric()->step(0.5)->minValue(1)->maxValue(12)->required()->live(),
                TextInput::make('shifts_per_day')->label('Shift per hari')->integer()->minValue(1)->maxValue(3)->required()->live(),
                TextInput::make('days_per_week')
                    ->label('Hari kerja per minggu')
                    ->helperText('Hanya dipakai untuk jam kontrak per minggu dan tarif per jam. Billed Hours tetap menghitung semua hari periode.')
                    ->integer()->minValue(1)->maxValue(7)->required()->live(),
            ])->columns(2),
            Section::make('Parameter Analisis')->schema([
                TextInput::make('default_vst_hours')
                    ->label('Default VST per blok (jam)')
                    ->numeric()->minValue(0.1)->maxValue(24)->required()->live(),
                TextInput::make('ts_standard_hours')
                    ->label('Standar troubleshooting / T/S (jam)')
                    ->numeric()->minValue(0.1)->maxValue(24)->required()->live(),
                TextInput::make('target_utilization_percent')
                    ->label('Target utilisasi (%)')
                    ->numeric()->minValue(50)->maxValue(100)->required()->live(),
                Radio::make('day_basis')
                    ->label('Basis hari periode')
                    ->options([
                        DayBasis::Covered->value => DayBasis::Covered->label(),
                        DayBasis::Calendar->value => DayBasis::Calendar->label(),
                    ])
                    ->required(),
            ])->columns(2),
            Section::make('Turunan (pratinjau langsung)')->schema([
                Placeholder::make('jam_kontrak_minggu')
                    ->label('Jam kontrak per minggu')
                    ->content(fn (): string => $this->previewWeeklyHours()),
                Placeholder::make('tarif_per_jam')
                    ->label('Tarif per mekanik-jam')
                    ->content(fn (): string => $this->previewRate()),
                Placeholder::make('kapasitas_per_hari')
                    ->label('Kapasitas efektif per mekanik per hari')
                    ->content(fn (): string => $this->previewCapacity()),
            ])->columns(3),
            Actions::make([
                Action::make('simpan')
                    ->label('Simpan')
                    ->requiresConfirmation()
                    ->modalDescription('Perubahan berlaku untuk seluruh periode (retroaktif) dan akan menghitung ulang dashboard.')
                    ->action(fn () => $this->save()),
            ]),
        ])->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $hasil = app(SettingsUpdater::class)->save($data);

        if ($hasil['minutes_changed']) {
            Notification::make()->title('Evaluasi ulang batas jam shift dijalankan di latar belakang')->success()->send();
        } else {
            Notification::make()->title('Asumsi kontrak disimpan')->success()->send();
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function riwayat(): array
    {
        return Setting::query()->first()?->activities()
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn ($a): array => [
                'waktu' => $a->created_at?->format('d M Y H:i'),
                'oleh' => $a->causer?->name ?? '-',
                'perubahan' => $a->description,
                'properties' => $a->properties?->toArray() ?? [],
            ])
            ->all() ?? [];
    }

    private function previewWeeklyHours(): string
    {
        $d = $this->data;

        return number_format((float) ($d['mechanics_per_shift'] ?? 0) * (float) ($d['hours_per_shift'] ?? 0) * (float) ($d['shifts_per_day'] ?? 0) * (float) ($d['days_per_week'] ?? 0), 0, ',', '.').' jam';
    }

    private function previewRate(): string
    {
        $d = $this->data;
        $jam = (float) ($d['mechanics_per_shift'] ?? 0) * (float) ($d['hours_per_shift'] ?? 0) * (float) ($d['shifts_per_day'] ?? 0) * (float) ($d['days_per_week'] ?? 0);

        if ($jam <= 0) {
            return '-';
        }

        return 'Rp'.number_format((float) ($d['weekly_fee_rupiah'] ?? 0) / $jam, 0, ',', '.');
    }

    private function previewCapacity(): string
    {
        $d = $this->data;

        return number_format((float) ($d['hours_per_shift'] ?? 0) * (float) ($d['shifts_per_day'] ?? 0) * ((float) ($d['target_utilization_percent'] ?? 0) / 100), 1, ',', '.').' jam';
    }
}
