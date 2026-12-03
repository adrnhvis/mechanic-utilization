<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\BillingSummaryTable;
use App\Filament\Widgets\DataCoverageBanner;
use App\Filament\Widgets\JobEfficiencySummary;
use App\Filament\Widgets\KpiOverview;
use App\Filament\Widgets\WorkOrderStatusChart;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;

/**
 * Executive Dashboard (FEAT-08 bagian c, filter header).
 * Filter Tahun dan Bulan. Bulan "Full Year" berarti null. Default: bulan terakhir yang punya import aktif.
 */
class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    public function getWidgets(): array
    {
        return [
            DataCoverageBanner::class,
            KpiOverview::class,
            BillingSummaryTable::class,
            JobEfficiencySummary::class,
            WorkOrderStatusChart::class,
        ];
    }

    protected static ?string $navigationLabel = 'Executive Dashboard';

    protected static ?int $navigationSort = 1;

    public function mount(): void
    {
        // Sumber tunggal untuk default: dropdown dan widget membaca nilai yang sama.
        $default = $this->periodeDefault();
        $this->filters = array_merge([
            'year' => $default['year'],
            'month' => $default['month'],
        ], $this->filters ?? []);
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('year')
                ->label('Tahun')
                ->options(fn (): array => $this->tahunTersedia())
                ->default(fn (): int => $this->periodeDefault()['year'])
                ->live(),
            Select::make('month')
                ->label('Bulan')
                ->options(array_merge(['' => 'Full Year'], [
                    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
                    7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
                ]))
                ->default(fn (): int => (int) $this->periodeDefault()['month'])
                ->live(),
        ])->columns(2);
    }

    /** @return array<int, int> */
    private function tahunTersedia(): array
    {
        $tahun = DB::table('imports')->where('is_active', true)->distinct()->orderBy('period_year')->pluck('period_year')->all();
        $tahun[] = (int) now()->year;

        return collect($tahun)->unique()->sort()->mapWithKeys(fn ($t): array => [(int) $t => (string) $t])->all();
    }

    /** @return array{year: int, month: ?int} */
    private function periodeDefault(): array
    {
        $terakhir = DB::table('imports')->where('is_active', true)
            ->orderByDesc('period_year')->orderByDesc('period_month')->first();

        if ($terakhir === null) {
            return ['year' => (int) now()->year, 'month' => (int) now()->month];
        }

        return ['year' => (int) $terakhir->period_year, 'month' => (int) $terakhir->period_month];
    }
}
