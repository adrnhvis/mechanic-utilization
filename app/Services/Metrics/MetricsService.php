<?php

namespace App\Services\Metrics;

use App\Enums\PendingReason;
use App\Enums\VstSource;
use App\Models\Anomaly;
use App\Models\DailyWorkload;
use App\Models\JobBlock;
use App\Models\Mechanic;
use App\Models\WorkLog;
use App\Services\Settings\SettingsRepository;
use App\Services\Status\WorkOrderStatusResolver;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Menyusun angka dashboard untuk satu periode (FEAT-08 bagian d dan e).
 * Membaca tabel dan memanggil MetricsCalculator. Tidak ada format tampilan di sini.
 */
final class MetricsService
{
    public function __construct(
        private readonly MetricsCalculator $calc,
        private readonly PeriodResolver $periods,
        private readonly WorkOrderStatusResolver $status,
    ) {}

    /**
     * Cache 1 jam dengan key berversi (FEAT-08, AP-6). Versi naik saat import, edit VST, atau settings berubah.
     *
     * @return array<string, mixed>
     */
    public function forPeriod(int $year, ?int $month): array
    {
        $scope = 'dashboard:'.$year.':'.($month ?? 'all');

        // Cache hanya menyimpan data primitif. Objek CarbonImmutable di-serialize sebagai
        // __PHP_Incomplete_Class saat dibaca ulang, jadi tanggal disimpan sebagai string.
        $data = Cache::remember(MetricsCache::key($scope), 3600, function () use ($year, $month): array {
            $m = $this->hitungPeriode($year, $month);
            $m['period'] = [
                ...$m['period'],
                'start' => $m['period']['start']->toDateString(),
                'end' => $m['period']['end']->toDateString(),
            ];

            return $m;
        });

        $data['period']['start'] = CarbonImmutable::parse($data['period']['start']);
        $data['period']['end'] = CarbonImmutable::parse($data['period']['end']);

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function hitungPeriode(int $year, ?int $month): array
    {
        $setting = app(SettingsRepository::class)->current();
        $period = $this->periods->resolve($year, $month);

        $start = $period['start']->toDateString();
        $end = $period['end']->toDateString();

        $billed = $this->calc->billedMinutes($period['days'], $setting->mechanics_per_shift, $setting->minutes_per_shift, $setting->shifts_per_day);

        $logs = WorkLog::query()
            ->whereHas('import', fn ($q) => $q->where('is_active', true))
            ->whereDate('work_date', '>=', $start)->whereDate('work_date', '<=', $end)
            ->where('duration_minutes', '>', 0)
            ->get(['work_date', 'shift', 'mechanic_id', 'duration_minutes', 'is_waiting_travel', 'mo_number', 'job_category']);

        $recorded = (int) $logs->sum('duration_minutes');
        $waitingTravel = (int) $logs->where('is_waiting_travel', true)->sum('duration_minutes');
        $ts = $this->troubleshooting($logs, (int) $setting->ts_standard_minutes);

        $blocks = JobBlock::query()
            ->whereHas('import', fn ($q) => $q->where('is_active', true))
            ->whereDate('work_date', '>=', $start)->whereDate('work_date', '<=', $end)
            ->where('total_minutes', '>', 0)
            ->get();

        $defaultVst = (int) $setting->default_vst_minutes;
        $vstEffective = 0;
        $vstDefault = 0;
        $actual = 0;
        foreach ($blocks as $block) {
            $eff = $block->effectiveVstMinutes($defaultVst);
            $vstEffective += $eff;
            $actual += $block->total_minutes;
            if ($block->vstSource() === VstSource::Default) {
                $vstDefault += $eff;
            }
        }

        $moNumbers = $blocks->pluck('mo_number')->all();
        $activeMo = $this->calc->activeMoCount($moNumbers);
        $pending = $this->pendingBreakdown($end, array_values(array_unique(array_filter($moNumbers))));
        $done = $activeMo - array_sum($pending);

        $over = $this->overContract($logs, $setting);

        return [
            'period' => $period,
            'days' => $period['days'],
            'billed_minutes' => $billed,
            'recorded_minutes' => $recorded,
            'utilization_bp' => $this->calc->utilizationBp($recorded, $billed),
            'idle_minutes' => $this->calc->idleMinutes($billed, $recorded),
            'over_contract_minutes' => $over,
            'value_recorded_rupiah' => $this->valueRecorded($recorded, $setting),
            'per_shift' => $this->perShift($logs, $period['days'], $setting),
            'per_mechanic' => $this->perMechanic($logs, $blocks, $setting),
            'anomaly_counts' => $this->anomalyCounts($start, $end),
            'breakdown' => $this->breakdown($year, $month, $setting),
            'weeks' => round($period['days'] / 7, 2),
            'fee_period_rupiah' => $this->feePeriod($period['days'], $setting),
            'rate_per_mechanic_hour_rupiah' => $this->ratePerMechanicHour($setting),
            'contract_minutes_per_week' => $this->calc->contractMinutesPerWeek($setting->mechanics_per_shift, $setting->minutes_per_shift, $setting->shifts_per_day, $setting->days_per_week),
            'waiting_travel_minutes' => $waitingTravel,
            'waiting_travel_bp' => $recorded > 0 ? (int) round(10000 * $waitingTravel / $recorded) : null,
            'block_count' => $blocks->count(),
            'vst_effective_minutes' => $vstEffective,
            'vst_default_minutes' => $vstDefault,
            'actual_block_minutes' => $actual,
            'efficiency_bp' => $this->calc->efficiencyBp($vstEffective, $actual),
            'default_vst_share_bp' => $this->calc->defaultVstShareBp($vstDefault, $vstEffective),
            'std_hours_earned_minutes' => $this->calc->stdHoursEarnedMinutes($vstEffective),
            'active_mo_count' => $activeMo,
            'mo_done' => $done,
            'mo_pending' => array_sum($pending),
            'mo_pending_breakdown' => $pending,
            'job_done_bp' => $this->calc->jobDoneBp($done, $activeMo),
            'done_per_day' => $period['days'] > 0 ? round($done / $period['days'], 2) : null,
            'avg_minutes_per_mo' => $this->calc->averageMinutesPerMo($actual, $activeMo),
            'ts_standard_minutes' => $ts['standard_minutes'],
            'ts_count' => $ts['count'],
            'ts_minutes' => $ts['minutes'],
            'ts_avg_minutes' => $ts['avg_minutes'],
            'ts_within_count' => $ts['within_count'],
            'ts_over_count' => $ts['over_count'],
            'missing_days' => $this->missingDays($period),
            'exceeds_shift_count' => Anomaly::query()
                ->whereHas('import', fn ($q) => $q->where('is_active', true))
                ->where('code', 'EXCEEDS_MAX_SHIFT_HOURS')
                ->whereDate('work_date', '>=', $start)->whereDate('work_date', '<=', $end)
                ->count(),
        ];
    }

    /**
     * Pekerjaan troubleshooting (T/S) dari Activity Type yang mengandung "troubleshoot",
     * dibandingkan dengan standar jam T/S. Tanpa kolom validasi supervisor.
     *
     * @return array{standard_minutes: int, count: int, minutes: int, avg_minutes: ?int, within_count: int, over_count: int}
     */
    private function troubleshooting(Collection $logs, int $standardMinutes): array
    {
        $ts = $logs->filter(fn ($l): bool => str_contains(strtolower((string) $l->job_category), 'troubleshoot'));
        $count = $ts->count();
        $minutes = (int) $ts->sum('duration_minutes');
        $within = $ts->filter(fn ($l): bool => (int) $l->duration_minutes <= $standardMinutes)->count();

        return [
            'standard_minutes' => $standardMinutes,
            'count' => $count,
            'minutes' => $minutes,
            'avg_minutes' => $count > 0 ? (int) round($minutes / $count) : null,
            'within_count' => $within,
            'over_count' => $count - $within,
        ];
    }

    /**
     * Hari dalam rentang covered yang tidak punya work log (banner data tidak lengkap, FEAT-08 bagian c).
     *
     * @return list<string> tanggal Y-m-d
     */
    private function missingDays(array $period): array
    {
        $ranges = $this->periods->dateRanges((int) $period['year'], $period['month']);
        if ($ranges === []) {
            return [];
        }

        $mulai = $ranges[0]['start']->toDateString();
        $akhir = $ranges[count($ranges) - 1]['end']->toDateString();

        // Sumber sama dengan PeriodResolver (daily_workloads.has_data), supaya covered dan peringatan konsisten.
        $adaData = DailyWorkload::query()
            ->whereDate('work_date', '>=', $mulai)
            ->whereDate('work_date', '<=', $akhir)
            ->where('has_data', true)
            ->pluck('work_date')
            ->map(fn ($tanggal): string => CarbonImmutable::parse($tanggal)->toDateString())
            ->flip();

        $hari = [];
        foreach ($ranges as $range) {
            for ($d = $range['start']; $d->lte($range['end']); $d = $d->addDay()) {
                if (! $adaData->has($d->toDateString())) {
                    $hari[] = $d->toDateString();
                }
            }
        }

        return $hari;
    }

    /**
     * Status MO as-of tanggal akhir periode (R-13). Hasil dikelompokkan per alasan Pending.
     *
     * @param  list<string>  $moNumbers
     * @return array{waiting_part: int, move_job: int, hand_over: int, no_keyword: int}
     */
    private function pendingBreakdown(string $endDate, array $moNumbers): array
    {
        $result = ['waiting_part' => 0, 'move_job' => 0, 'hand_over' => 0, 'no_keyword' => 0];
        if ($moNumbers === []) {
            return $result;
        }

        $asOf = CarbonImmutable::parse($endDate);
        $logsByMo = WorkLog::query()
            ->whereHas('import', fn ($q) => $q->where('is_active', true))
            ->whereIn('mo_number', $moNumbers)
            ->whereDate('work_date', '<=', $endDate)
            ->get(['work_date', 'shift', 'start_at', 'sheet_name', 'excel_row', 'status_hit', 'pending_reason_hit', 'mo_number'])
            ->groupBy('mo_number');

        foreach ($logsByMo as $mo => $logs) {
            $resolved = $this->status->asOf(
                collect($logs)->map(fn (WorkLog $l): array => [
                    'work_date' => CarbonImmutable::parse($l->work_date),
                    'shift' => $l->shift,
                    'start_at' => $l->start_at,
                    'sheet_name' => $l->sheet_name,
                    'excel_row' => $l->excel_row,
                    'status_hit' => $l->status_hit?->value,
                    'pending_reason_hit' => $l->pending_reason_hit?->value,
                ]),
                $asOf,
            );

            if ($resolved['status']->value !== 'pending') {
                continue;
            }

            $reason = $resolved['pending_reason'];
            $key = match ($reason) {
                PendingReason::WaitingPart => 'waiting_part',
                PendingReason::MoveJob => 'move_job',
                PendingReason::HandOver => 'hand_over',
                default => 'no_keyword',
            };
            $result[$key]++;
        }

        return $result;
    }

    /** Over Contract periode = Σ max(0, Recorded − Billed) per hari (R-04). */
    private function overContract(Collection $logs, $setting): int
    {
        $billedPerDay = $setting->mechanics_per_shift * $setting->minutes_per_shift * $setting->shifts_per_day;
        $perDay = $logs->groupBy(fn ($l): string => CarbonImmutable::parse($l->work_date)->toDateString())
            ->map(fn (Collection $day): int => (int) $day->sum('duration_minutes'));

        return (int) $perDay->sum(fn (int $recordedDay): int => $this->calc->overContractMinutes($recordedDay, $billedPerDay));
    }

    /**
     * Rincian per baris periode (FEAT-08 komponen 7–8). Bulan terpilih: Minggu 1–5 (tanggal 1–7, 8–14, 15–21, 22–28, 29–akhir).
     * Full Year: per bulan. Baris tanpa hari Covered tidak ditampilkan. Baris Total = nilai periode, bukan rata-rata.
     *
     * @return list<array<string, mixed>>
     */
    private function breakdown(int $year, ?int $month, $setting): array
    {
        $rows = [];
        if ($month === null) {
            for ($m = 1; $m <= 12; $m++) {
                $r = $this->rowFor($year, $m, null, null, $setting);
                if ($r !== null) {
                    $rows[] = $r;
                }
            }

            return $rows;
        }

        $akhir = CarbonImmutable::create($year, $month, 1)->endOfMonth()->day;
        $batas = [[1, 7], [8, 14], [15, 21], [22, 28], [29, $akhir]];
        foreach ($batas as $i => [$dari, $sampai]) {
            if ($dari > $akhir) {
                continue;
            }
            $r = $this->rowFor($year, $month, $dari, min($sampai, $akhir), $setting, 'W'.($i + 1));
            if ($r !== null) {
                $rows[] = $r;
            }
        }

        return $rows;
    }

    /**
     * Satu baris breakdown. Null jika tidak ada hari Covered di rentang itu.
     *
     * @return array<string, mixed>|null
     */
    private function rowFor(int $year, int $month, ?int $dari, ?int $sampai, $setting, ?string $label = null): ?array
    {
        $awal = $dari === null
            ? CarbonImmutable::create($year, $month, 1)
            : CarbonImmutable::create($year, $month, $dari);
        $akhirTgl = $dari === null
            ? CarbonImmutable::create($year, $month, 1)->endOfMonth()
            : CarbonImmutable::create($year, $month, $sampai);

        // Covered = tanggal 1 sampai hari terakhir yang punya data (sama dengan PeriodResolver), hari kosong di tengah ikut.
        $hariTerakhirData = $this->periods->coveredDaysInMonth($year, $month);
        $akhirCovered = min($akhirTgl->day, $hariTerakhirData);
        $hariCovered = max(0, $akhirCovered - $awal->day + 1);
        if ($hariCovered === 0) {
            return null;
        }

        $logs = WorkLog::query()
            ->whereHas('import', fn ($q) => $q->where('is_active', true))
            ->whereDate('work_date', '>=', $awal->toDateString())
            ->whereDate('work_date', '<=', $akhirTgl->toDateString())
            ->where('duration_minutes', '>', 0)
            ->get(['duration_minutes']);
        $recorded = (int) $logs->sum('duration_minutes');

        $billed = $this->calc->billedMinutes($hariCovered, $setting->mechanics_per_shift, $setting->minutes_per_shift, $setting->shifts_per_day);

        return [
            'label' => $label ?? $awal->translatedFormat('F'),
            'range' => $dari === null ? null : $awal->format('j').'–'.$akhirTgl->format('j M'),
            'days' => $hariCovered,
            'billed_minutes' => $billed,
            'recorded_minutes' => $recorded,
            'utilization_bp' => $this->calc->utilizationBp($recorded, $billed),
            'fee_rupiah' => (int) round($setting->weekly_fee_rupiah * $hariCovered / 7),
        ];
    }

    /**
     * Jumlah anomali per kode pada periode, dari import aktif (FEAT-08 komponen 12).
     *
     * @return array<string, int>
     */
    private function anomalyCounts(string $start, string $end): array
    {
        return Anomaly::query()
            ->whereHas('import', fn ($q) => $q->where('is_active', true))
            ->where(fn ($q) => $q->whereNull('work_date')->orWhereBetween('work_date', [$start, $end]))
            ->get()
            ->groupBy(fn (Anomaly $a): string => $a->code->value)
            ->map->count()
            ->all();
    }

    /**
     * Per mekanik (R-17, R-18). Penyebut utilisasi = shift tercatat × Hm (bukan kapasitas kontrak).
     *
     * @return list<array<string, mixed>>
     */
    private function perMechanic(Collection $logs, Collection $blocks, $setting): array
    {
        $dengan = $logs->filter(fn ($l) => $l->mechanic_id !== null);
        $ids = $dengan->pluck('mechanic_id')->unique();
        $kode = Mechanic::query()->whereIn('id', $ids)->get(['id', 'code', 'name', 'is_registered'])->keyBy('id');

        $rows = [];
        foreach ($dengan->groupBy('mechanic_id') as $mid => $ml) {
            $recorded = (int) $ml->sum('duration_minutes');
            $shiftTercatat = $ml->filter(fn ($l) => (int) $l->duration_minutes > 0)
                ->map(fn ($l) => CarbonImmutable::parse($l->work_date)->toDateString().'|'.$l->shift)
                ->unique()->count();
            $mb = $blocks->where('mechanic_id', $mid);
            $vst = (int) $mb->sum(fn ($b) => $b->effectiveVstMinutes((int) $setting->default_vst_minutes));
            $actual = (int) $mb->sum('total_minutes');

            $rows[] = [
                'mechanic_id' => (int) $mid,
                'code' => $kode[$mid]->code ?? '?',
                'name' => $kode[$mid]->name ?? '',
                'is_registered' => (bool) ($kode[$mid]->is_registered ?? false),
                'shifts_worked' => $shiftTercatat,
                'capacity_minutes' => $shiftTercatat * (int) $setting->minutes_per_shift,
                'recorded_minutes' => $recorded,
                'idle_minutes' => $shiftTercatat * (int) $setting->minutes_per_shift - $recorded,
                'utilization_bp' => $this->calc->mechanicUtilizationBp($recorded, $shiftTercatat, (int) $setting->minutes_per_shift),
                'block_count' => $mb->count(),
                'vst_minutes' => $vst,
                'efficiency_bp' => $this->calc->efficiencyBp($vst, $actual),
            ];
        }

        usort($rows, fn (array $a, array $b): int => ($b['utilization_bp'] ?? -1) <=> ($a['utilization_bp'] ?? -1));

        return $rows;
    }

    /**
     * Per shift (R-16): Billed = D × M × H per shift; Recorded dari log shift itu.
     * Shift di luar shifts_per_day tidak punya kapasitas (Billed 0, utilisasi null).
     *
     * @return array<string, array{billed: int, recorded: int, utilization_bp: ?int, waiting_travel: int}>
     */
    private function perShift(Collection $logs, int $days, $setting): array
    {
        $urutan = ['morning' => 1, 'evening' => 2, 'overnight' => 3];
        $out = [];
        foreach ($urutan as $shift => $urut) {
            $dalam = $urut <= (int) $setting->shifts_per_day;
            $rekam = $logs->where('shift', $shift);
            $recorded = (int) $rekam->sum('duration_minutes');
            $billed = $dalam ? $this->calc->billedMinutes($days, $setting->mechanics_per_shift, $setting->minutes_per_shift, 1) : 0;

            $out[$shift] = [
                'billed' => $billed,
                'recorded' => $recorded,
                'utilization_bp' => $dalam ? $this->calc->shiftUtilizationBp($recorded, $days, $setting->mechanics_per_shift, $setting->minutes_per_shift) : null,
                'waiting_travel' => (int) $rekam->where('is_waiting_travel', true)->sum('duration_minutes'),
            ];
        }

        return $out;
    }

    /** R-07: fee periode = round(F × D ÷ 7). Prorata per hari kalender, bukan W. */
    private function feePeriod(int $days, $setting): int
    {
        return (int) round($setting->weekly_fee_rupiah * $days / 7);
    }

    /** R-06: tarif = F ÷ jam kontrak per minggu. Null jika jam nol. */
    private function ratePerMechanicHour($setting): ?int
    {
        $jam = $this->calc->contractMinutesPerWeek($setting->mechanics_per_shift, $setting->minutes_per_shift, $setting->shifts_per_day, $setting->days_per_week);

        return $jam > 0 ? (int) round($setting->weekly_fee_rupiah / ($jam / 60)) : null;
    }

    /** Nilai Recorded dalam rupiah (R-08): Recorded × F ÷ (M × Hm × S × W). */
    private function valueRecorded(int $recordedMinutes, $setting): ?int
    {
        $denominator = $setting->mechanics_per_shift * $setting->minutes_per_shift * $setting->shifts_per_day * $setting->days_per_week;
        if ($denominator <= 0) {
            return null;
        }

        return (int) round($recordedMinutes * $setting->weekly_fee_rupiah / $denominator);
    }
}
