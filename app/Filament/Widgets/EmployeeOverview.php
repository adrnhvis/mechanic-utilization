<?php

namespace App\Filament\Widgets;

use App\Models\JobBlock;
use App\Models\Mechanic;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

/**
 * Ringkasan karyawan dan kepemilikan akun mobile. Selalu tampil, termasuk saat periode
 * belum punya data pekerjaan, karena angkanya tidak bergantung pada import.
 */
class EmployeeOverview extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    /**
     * Tiga hitungan ringan; dimuat langsung agar tidak ada placeholder di dashboard.
     */
    protected static ?bool $isLazyLoaded = false;

    protected function getStats(): array
    {
        $total = Mechanic::query()->count();
        $aktif = Mechanic::query()->where('is_registered', true)->count();
        $punyaAkun = Mechanic::query()->whereHas('user')->count();
        $bekerja = $this->bekerja();

        return [
            Stat::make('Total Karyawan', (string) $total)
                ->description($aktif.' aktif · '.($total - $aktif).' nonaktif')
                ->color('gray'),
            Stat::make('Punya Akun Mobile', (string) $punyaAkun)
                ->description(($total - $punyaAkun).' belum punya akun')
                ->color($punyaAkun === $total ? 'success' : 'warning'),
            Stat::make('Bekerja di Periode Ini', (string) $bekerja)
                ->description($this->labelPeriode())
                ->color($bekerja > 0 ? 'success' : 'gray'),
        ];
    }

    private function bekerja(): int
    {
        [$tahun, $bulan] = $this->periode();

        return JobBlock::query()
            ->where('period_year', $tahun)
            ->when($bulan !== null, fn (Builder $query): Builder => $query->where('period_month', $bulan))
            ->distinct()
            ->count('mechanic_id');
    }

    private function labelPeriode(): string
    {
        [$tahun, $bulan] = $this->periode();

        return $bulan === null ? 'Sepanjang tahun '.$tahun : 'Bulan '.$bulan.'/'.$tahun;
    }

    /**
     * @return array{0: int, 1: ?int}
     */
    private function periode(): array
    {
        $filters = $this->pageFilters ?? [];
        $tahun = (int) ($filters['year'] ?? now()->year);

        // Tanpa filter (widget di halaman Karyawan) memakai bulan berjalan.
        if (! array_key_exists('month', $filters)) {
            return [$tahun, (int) now()->month];
        }

        // Dashboard memakai '' untuk Full Year.
        return [$tahun, filled($filters['month']) ? (int) $filters['month'] : null];
    }
}
