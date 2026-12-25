<?php

namespace Database\Seeders;

use App\Enums\ImportSource;
use App\Enums\ImportStatus;
use App\Enums\UserRole;
use App\Models\Import;
use App\Models\Mechanic;
use App\Models\User;
use App\Services\Blocks\WorkLogEnricher;
use App\Services\Import\ImportPersister;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Data kerja demo (work_logs, job_blocks, work_orders, daily_workloads) untuk pengembangan
 * dan demo lokal, terutama agar halaman K-Means punya titik data yang bervariasi.
 *
 * Data dibangkitkan deterministik lalu disimpan lewat WorkLogEnricher + ImportPersister,
 * jalur yang sama dengan impor Excel. Periode yang sudah punya import aktif tidak ditimpa.
 */
class DemoWorkSeeder extends Seeder
{
    /** Periode bulanan yang dibangkitkan (tahun, bulan). */
    public const PERIODE = [
        [2026, 9],
        [2026, 10],
        [2026, 11],
    ];

    public const PREFIX_FILE = 'demo-seeder-';

    /** Jumlah log per pola hari: ringan, normal, sibuk, puncak. */
    private const JUMLAH_LOG = [2, 3, 5, 9];

    /** Durasi dasar (menit) per pola hari. */
    private const DURASI_DASAR = [90, 150, 210, 250];

    /** VST (menit) yang divariasikan per log. */
    private const VST = [120, 180, 180, 240];

    public function run(): void
    {
        if (! Mechanic::query()->whereIn('code', array_column(DemoKaryawanSeeder::DAFTAR, 0))->exists()) {
            $this->call(DemoKaryawanSeeder::class);
        }

        $user = User::query()->where('role', UserRole::Manager->value)->orderBy('id')->first()
            ?? User::query()->orderBy('id')->first();

        if ($user === null) {
            $this->command?->warn('Belum ada pengguna untuk pemilik import demo; data kerja demo dilewati.');

            return;
        }

        $mechanics = Mechanic::query()
            ->whereIn('code', array_column(DemoKaryawanSeeder::DAFTAR, 0))
            ->get()
            ->keyBy('code');

        foreach (self::PERIODE as [$year, $month]) {
            $periode = sprintf('%04d-%02d', $year, $month);

            $sudahAktif = Import::query()
                ->where('period_year', $year)
                ->where('period_month', $month)
                ->where('is_active', true)
                ->exists();

            if ($sudahAktif) {
                $this->command?->info("Periode {$periode} sudah punya import aktif; data kerja demo dilewati.");

                continue;
            }

            $namaFile = self::PREFIX_FILE.$periode.'.xlsx';

            $import = Import::query()->firstOrCreate(
                [
                    'period_year' => $year,
                    'period_month' => $month,
                    'original_filename' => $namaFile,
                ],
                [
                    'user_id' => $user->id,
                    'source' => ImportSource::Excel,
                    'stored_path' => null,
                    'file_hash' => hash('sha256', $namaFile),
                    'status' => ImportStatus::Queued,
                    'is_active' => false,
                ],
            );

            $logs = $this->logsForMonth($year, $month, $mechanics);
            $enriched = app(WorkLogEnricher::class)->enrich($logs)->all();

            $hasil = app(ImportPersister::class)->persist($import, $enriched);
            $hasil->forceFill([
                'sheets_read' => CarbonImmutable::create($year, $month, 1)->daysInMonth,
                'rows_read' => count($logs),
            ])->save();

            $this->command?->info("Data kerja demo {$periode}: {$hasil->work_logs_created} log, {$hasil->blocks_created} blok.");
        }
    }

    /**
     * @param  Collection<string, Mechanic>  $mechanics
     * @return list<array<string, mixed>>
     */
    private function logsForMonth(int $year, int $month, Collection $mechanics): array
    {
        $jumlahHari = CarbonImmutable::create($year, $month, 1)->daysInMonth;
        $kode = array_column(DemoKaryawanSeeder::DAFTAR, 0);
        $logs = [];

        for ($day = 1; $day <= $jumlahHari; $day++) {
            $tanggal = CarbonImmutable::create($year, $month, $day);
            $pola = ($day - 1 + $month) % 4;
            $jumlahLog = self::JUMLAH_LOG[$pola];

            for ($i = 0; $i < $jumlahLog; $i++) {
                $mekanik = $mechanics->get($kode[$i % count($kode)]);

                if ($mekanik === null) {
                    continue;
                }

                if ($i < 6) {
                    $shift = 'morning';
                    $mulai = 420 + ($i * 20);
                } elseif ($i < 8) {
                    $shift = 'evening';
                    $mulai = 900 + (($i - 6) * 30);
                } else {
                    $shift = 'overnight';
                    $mulai = 1140;
                }

                $durasi = max(30, self::DURASI_DASAR[$pola] + ((($day * 7 + $i * 11) % 31) - 15));
                $kategori = ['Repair', 'Preventive Maintenance', 'Troubleshooting', 'Repair'][($day + $i) % 4];
                $adaTravel = (($day + $i + $month) % 5) === 0;

                $deskripsi = match ($kategori) {
                    'Preventive Maintenance' => 'Servis berkala unit',
                    'Troubleshooting' => 'Analisa gangguan kelistrikan',
                    default => ['Perbaikan sistem rem', 'Ganti kampas kopling', 'Perbaikan bocor oli'][($day + $i) % 3],
                };

                if ($adaTravel) {
                    $deskripsi .= ' · travel ke unit';
                }

                $remarks = match (($day * 3 + $i + $month) % 9) {
                    0 => 'waiting part',
                    1 => 'move job',
                    2 => 'hand over',
                    default => 'ok',
                };

                $logs[] = [
                    'sheet_name' => sprintf('%02d', $day),
                    'excel_row' => 6 + $i,
                    'row_seq' => 0,
                    'work_date' => $tanggal,
                    'shift' => $shift,
                    'shift_raw' => ucfirst($shift),
                    'mechanic_id' => $mekanik->id,
                    'mechanic_raw' => $mekanik->code,
                    'mechanic_unknown' => false,
                    'unit_number' => sprintf('RTP%04d', (($day * 37 + $i * 13) % 900) + 100),
                    'mo_number' => sprintf('DEMO%02d%02d%02d%02d', $year % 100, $month, $day, $i + 1),
                    'function_group' => 'Mekanik',
                    'job_category' => $kategori,
                    'description' => $deskripsi,
                    'remarks' => $remarks,
                    'vst_raw_minutes' => self::VST[($day + $i) % 4],
                    'start_minute' => $mulai,
                    'finish_minute' => $mulai + $durasi,
                    'duration_minutes' => $durasi,
                    'is_duration_valid' => true,
                    'duration_anomaly' => null,
                    'carried_fields' => [],
                    'parse_notes' => [],
                ];
            }
        }

        return $logs;
    }
}
