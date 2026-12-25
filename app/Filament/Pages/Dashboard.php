<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\BillingSummaryTable;
use App\Filament\Widgets\DataCoverageBanner;
use App\Filament\Widgets\DataQualityPanel;
use App\Filament\Widgets\EmptyDashboardCard;
use App\Filament\Widgets\JobEfficiencySummary;
use App\Filament\Widgets\KpiOverview;
use App\Filament\Widgets\LatestCapacityCard;
use App\Filament\Widgets\MechanicPerformanceTable;
use App\Filament\Widgets\PeriodBreakdownChart;
use App\Filament\Widgets\PeriodBreakdownTable;
use App\Filament\Widgets\ShiftAnalysisTable;
use App\Filament\Widgets\TroubleshootingSummary;
use App\Filament\Widgets\WorkOrderSummary;
use App\Models\DailyWorkload;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;

/**
 * Executive Dashboard (FEAT-08 bagian c, filter header).
 * Filter Tahun dan Bulan. Bulan "Full Year" berarti null. Default: bulan terakhir yang punya import aktif.
 * Widget dikelompokkan per bagian agar angka ringkasan tidak berulang.
 */
class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    public function getWidgets(): array
    {
        // Empty state global (AC-08-7): periode tanpa data -> hanya kartu kosong, widget lain disembunyikan.
        if (! $this->periodeAdaData()) {
            return [EmptyDashboardCard::class];
        }

        return [
            DataCoverageBanner::class,
            KpiOverview::class,
            BillingSummaryTable::class,
            ShiftAnalysisTable::class,
            WorkOrderSummary::class,
            JobEfficiencySummary::class,
            TroubleshootingSummary::class,
            MechanicPerformanceTable::class,
            PeriodBreakdownTable::class,
            PeriodBreakdownChart::class,
            LatestCapacityCard::class,
            DataQualityPanel::class,
        ];
    }

    public function content(Schema $schema): Schema
    {
        if (! $this->periodeAdaData()) {
            return $schema->components([
                $this->getFiltersFormContentComponent(),
                Grid::make(1)->schema(fn (): array => $this->getWidgetsSchemaComponents($this->getWidgets())),
            ]);
        }

        return $schema->components([
            $this->getFiltersFormContentComponent(),
            Grid::make($this->getColumns())->schema(fn (): array => $this->getWidgetsSchemaComponents([
                DataCoverageBanner::class,
                KpiOverview::class,
            ])),
            $this->kelompok('Kontrak & Utilisasi', 'Fee, jam kontrak, dan pembagian per shift.', [
                BillingSummaryTable::class,
                ShiftAnalysisTable::class,
            ]),
            $this->kelompok('Penyelesaian MO', 'Status MO aktif per akhir periode.', [
                WorkOrderSummary::class,
            ]),
            $this->kelompok('Efisiensi & Troubleshooting', 'Perbandingan waktu aktual terhadap standar.', [
                JobEfficiencySummary::class,
                TroubleshootingSummary::class,
            ], 2),
            $this->kelompok('Analisis Mekanik & Tren Periode', 'Detail per mekanik dan rincian mingguan/bulanan.', [
                MechanicPerformanceTable::class,
                PeriodBreakdownTable::class,
                PeriodBreakdownChart::class,
            ]),
            $this->kelompok('Kualitas Data & Kapasitas', 'Anomali impor dan rekomendasi kapasitas terakhir.', [
                LatestCapacityCard::class,
                DataQualityPanel::class,
            ]),
        ]);
    }

    /**
     * @param  list<class-string>  $widgets
     */
    private function kelompok(string $heading, string $description, array $widgets, int $columns = 1): Section
    {
        return Section::make($heading)
            ->description($description)
            ->contained(false)
            ->schema([
                Grid::make($columns)->schema(fn (): array => $this->getWidgetsSchemaComponents($widgets)),
            ]);
    }

    protected static ?string $navigationLabel = 'Executive Dashboard';

    protected static ?int $navigationSort = 1;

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
                ->options(['' => 'Full Year'] + [
                    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
                    7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
                ])
                ->default(fn (): int => (int) $this->periodeDefault()['month'])
                ->live(),
        ])->columns(2);
    }

    private function periodeAdaData(): bool
    {
        $year = (int) ($this->filters['year'] ?? now()->year);
        $month = isset($this->filters['month']) && $this->filters['month'] !== '' ? (int) $this->filters['month'] : null;

        $q = DailyWorkload::query()->where('period_year', $year)->where('has_data', true);
        if ($month !== null) {
            $q->where('period_month', $month);
        }

        return $q->exists();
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
