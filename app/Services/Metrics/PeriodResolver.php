<?php

namespace App\Services\Metrics;

use App\Enums\DayBasis;
use App\Models\DailyWorkload;
use App\Models\Import;
use App\Services\Settings\SettingsRepository;
use Carbon\CarbonImmutable;

/**
 * Rentang periode dan jumlah hari D (PRD §9.2, FEAT-08 bagian e).
 * Covered: hari dari 1 sampai tanggal terakhir yang punya data, per bulan yang punya import aktif.
 * Calendar: seluruh hari kalender periode.
 */
final class PeriodResolver
{
    /**
     * @return array{start: CarbonImmutable, end: CarbonImmutable, days: int, label: string, is_full_year: bool, month: ?int, year: int}
     */
    public function resolve(int $year, ?int $month): array
    {
        $basis = app(SettingsRepository::class)->current()->day_basis;

        if ($month === null) {
            $start = CarbonImmutable::create($year, 1, 1);
            $end = CarbonImmutable::create($year, 12, 31);
            $days = $basis === DayBasis::Calendar
                ? $start->diffInDays($end) + 1
                : $this->coveredDaysInYear($year);

            return [
                'start' => $start, 'end' => $end, 'days' => $days, 'year' => $year, 'month' => null,
                'is_full_year' => true, 'label' => "Tahun {$year}",
            ];
        }

        $start = CarbonImmutable::create($year, $month, 1);
        $end = $start->endOfMonth();
        $days = $basis === DayBasis::Calendar
            ? $start->daysInMonth
            : $this->coveredDaysInMonth($year, $month);

        return [
            'start' => $start, 'end' => $end, 'days' => $days, 'year' => $year, 'month' => $month,
            'is_full_year' => false, 'label' => $start->translatedFormat('F Y'),
        ];
    }

    /**
     * Rentang tanggal yang dicakup periode. Covered: tanggal 1 sampai hari data terakhir
     * pada tiap bulan yang punya import aktif. Calendar: seluruh hari kalender periode.
     *
     * @return list<array{start: CarbonImmutable, end: CarbonImmutable}>
     */
    public function dateRanges(int $year, ?int $month): array
    {
        $basis = app(SettingsRepository::class)->current()->day_basis;

        if ($basis === DayBasis::Calendar) {
            if ($month === null) {
                return [[
                    'start' => CarbonImmutable::create($year, 1, 1),
                    'end' => CarbonImmutable::create($year, 12, 31),
                ]];
            }

            $start = CarbonImmutable::create($year, $month, 1);

            return [['start' => $start, 'end' => $start->endOfMonth()]];
        }

        $bulan = $month === null ? range(1, 12) : [$month];
        $ranges = [];
        foreach ($bulan as $m) {
            $lastDay = $this->lastDataDay($year, $m);
            if ($lastDay === null) {
                continue;
            }

            $ranges[] = [
                'start' => CarbonImmutable::create($year, $m, 1),
                'end' => CarbonImmutable::create($year, $m, $lastDay),
            ];
        }

        return $ranges;
    }

    /** Hari dari tanggal 1 sampai tanggal terakhir yang punya work log, dalam bulan itu. 0 jika belum diimport. */
    public function coveredDaysInMonth(int $year, int $month): int
    {
        $lastDay = $this->lastDataDay($year, $month);

        return $lastDay ?? 0;
    }

    /** Jumlah hari Covered di seluruh tahun: jumlah per bulan yang punya import aktif. */
    public function coveredDaysInYear(int $year): int
    {
        $total = 0;
        for ($m = 1; $m <= 12; $m++) {
            $total += $this->coveredDaysInMonth($year, $m);
        }

        return $total;
    }

    /** Tanggal sheet terakhir yang berisi data pada bulan itu, atau null jika tidak ada import aktif. */
    private function lastDataDay(int $year, int $month): ?int
    {
        $aktif = Import::query()->where('period_year', $year)->where('period_month', $month)->where('is_active', true)->exists();
        if (! $aktif) {
            return null;
        }

        $max = DailyWorkload::query()
            ->whereYear('work_date', $year)
            ->whereMonth('work_date', $month)
            ->where('has_data', true)
            ->max('work_date');

        return $max === null ? null : (int) CarbonImmutable::parse($max)->day;
    }
}
