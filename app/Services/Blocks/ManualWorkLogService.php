<?php

namespace App\Services\Blocks;

use App\Enums\ImportSource;
use App\Enums\ImportStatus;
use App\Models\Anomaly;
use App\Models\DailyWorkload;
use App\Models\Import;
use App\Models\JobBlock;
use App\Models\Mechanic;
use App\Models\User;
use App\Models\WorkLog;
use App\Models\WorkOrder;
use App\Services\Import\DurationCalculator;
use App\Services\Import\ImportPersister;
use App\Services\Import\ValueParser;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Input kerja manual: menyimpan satu WorkLog lalu membangun ulang agregat bulan tersebut.
 *
 * Satu bulan hanya punya satu dataset aktif (lihat ImportPersister). Karena itu entri manual
 * disimpan pada satu Import ber-source manual per periode, dan seluruh entri manual bulan itu
 * diproses ulang bersama agar job_blocks, work_orders, anomalies, dan daily_workloads konsisten.
 */
final class ManualWorkLogService
{
    public const SHEET_NAME = 'MN';

    public function __construct(
        private readonly ImportPersister $persister,
        private readonly WorkLogEnricher $enricher,
        private readonly DurationCalculator $duration,
        private readonly ValueParser $valueParser,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $user): WorkLog
    {
        $mechanic = $this->mechanic($data);
        $tanggal = CarbonImmutable::parse((string) $data['work_date']);

        $import = $this->manualImport($tanggal->year, $tanggal->month, $user);
        $excelRow = $this->nextExcelRow($import);

        $logs = $this->rawLogs($import);
        $logs[] = $this->rawLog($data, $mechanic, $excelRow);

        $this->persist($import, $logs);

        return WorkLog::query()
            ->where('import_id', $import->id)
            ->where('excel_row', $excelRow)
            ->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(WorkLog $workLog, array $data): WorkLog
    {
        $import = $this->manualImportOf($workLog);
        $mechanic = $this->mechanic($data);
        $tanggal = CarbonImmutable::parse((string) $data['work_date']);

        // Pindah bulan: entri lama dihapus dari import lama, lalu dibuat ulang di import bulan baru.
        if ((int) $import->period_year !== $tanggal->year || (int) $import->period_month !== $tanggal->month) {
            $this->delete($workLog);

            return $this->create($data, $import->user);
        }

        $excelRow = (int) $workLog->excel_row;
        $logs = array_values(array_filter(
            $this->rawLogs($import),
            fn (array $log): bool => (int) $log['excel_row'] !== $excelRow,
        ));
        $logs[] = $this->rawLog($data, $mechanic, $excelRow);

        $this->persist($import, $logs);

        return WorkLog::query()
            ->where('import_id', $import->id)
            ->where('excel_row', $excelRow)
            ->firstOrFail();
    }

    public function delete(WorkLog $workLog): void
    {
        $import = $this->manualImportOf($workLog);
        $excelRow = (int) $workLog->excel_row;
        $moNumbers = WorkLog::query()
            ->where('import_id', $import->id)
            ->whereNotNull('mo_number')
            ->distinct()
            ->pluck('mo_number')
            ->all();

        $logs = array_values(array_filter(
            $this->rawLogs($import),
            fn (array $log): bool => (int) $log['excel_row'] !== $excelRow,
        ));

        if ($logs !== []) {
            $this->persist($import, $logs);

            return;
        }

        // Tidak ada entri tersisa: bersihkan seluruh jejak periode ini tanpa menyisakan workload basi.
        DB::transaction(function () use ($import, $moNumbers): void {
            Anomaly::query()->where('import_id', $import->id)->delete();
            JobBlock::query()->where('import_id', $import->id)->delete();
            WorkLog::query()->where('import_id', $import->id)->delete();
            DailyWorkload::query()
                ->where('period_year', $import->period_year)
                ->where('period_month', $import->period_month)
                ->delete();

            foreach ($moNumbers as $moNumber) {
                if (! WorkLog::query()->where('mo_number', $moNumber)->exists()) {
                    WorkOrder::query()->where('mo_number', $moNumber)->delete();
                }
            }

            $import->delete();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function mechanic(array $data): Mechanic
    {
        $mechanic = Mechanic::query()->find($data['mechanic_id'] ?? null);

        if ($mechanic === null) {
            throw new InvalidArgumentException('Mekanik tidak ditemukan.');
        }

        if (! $mechanic->is_registered) {
            throw new InvalidArgumentException('Mekanik belum terdaftar. Daftarkan mekanik terlebih dahulu.');
        }

        return $mechanic;
    }

    private function manualImport(int $year, int $month, User $user): Import
    {
        return Import::query()->firstOrCreate(
            [
                'period_year' => $year,
                'period_month' => $month,
                'source' => ImportSource::Manual->value,
            ],
            [
                'user_id' => $user->id,
                'original_filename' => 'Input manual',
                'stored_path' => null,
                'file_hash' => null,
                'status' => ImportStatus::Completed,
                'is_active' => false,
            ],
        );
    }

    private function manualImportOf(WorkLog $workLog): Import
    {
        $import = $workLog->import;

        if ($import === null || $import->source !== ImportSource::Manual) {
            throw new InvalidArgumentException('Hanya entri input manual yang dapat diubah di halaman ini.');
        }

        return $import;
    }

    private function nextExcelRow(Import $import): int
    {
        return (int) WorkLog::query()->where('import_id', $import->id)->max('excel_row') + 1;
    }

    /**
     * Mengubah WorkLog tersimpan kembali menjadi bentuk array yang diterima ImportPersister.
     *
     * @return list<array<string, mixed>>
     */
    private function rawLogs(Import $import): array
    {
        return WorkLog::query()
            ->where('import_id', $import->id)
            ->orderBy('excel_row')
            ->get()
            ->map(fn (WorkLog $log): array => $this->fromModel($log))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function fromModel(WorkLog $log): array
    {
        $durasi = $this->duration->calculate($log->start_minute, $log->finish_minute, $log->shift);

        return [
            'sheet_name' => $log->sheet_name,
            'excel_row' => (int) $log->excel_row,
            'row_seq' => 0,
            'work_date' => CarbonImmutable::parse($log->work_date),
            'shift' => $log->shift,
            'mechanic_id' => $log->mechanic_id,
            'mechanic_raw' => $log->mechanic_raw,
            'unit_number' => $log->unit_number,
            'mo_number' => $log->mo_number,
            'function_group' => $log->function_group,
            'job_category' => $log->job_category,
            'description' => $log->description,
            'remarks' => $log->remarks,
            'vst_raw_minutes' => $log->vst_raw_minutes,
            'start_minute' => $log->start_minute,
            'finish_minute' => $log->finish_minute,
            'duration_minutes' => $durasi['minutes'],
            'is_duration_valid' => $durasi['valid'],
            'duration_anomaly' => $durasi['anomaly'],
            'carried_fields' => [],
            'parse_notes' => [],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function rawLog(array $data, Mechanic $mechanic, int $excelRow): array
    {
        $tanggal = CarbonImmutable::parse((string) $data['work_date']);
        $shift = (string) $data['shift'];
        $start = $this->parseTime($data['start'] ?? null);
        $finish = $this->parseTime($data['finish'] ?? null);
        $durasi = $this->duration->calculate($start, $finish, $shift);

        return [
            'sheet_name' => self::SHEET_NAME,
            'excel_row' => $excelRow,
            'row_seq' => 0,
            'work_date' => $tanggal,
            'shift' => $shift,
            'mechanic_id' => $mechanic->id,
            'mechanic_raw' => $mechanic->code,
            'unit_number' => $data['unit_number'] ?? null,
            'mo_number' => $data['mo_number'] ?? null,
            'function_group' => $data['function_group'] ?? null,
            'job_category' => $data['job_category'] ?? null,
            'description' => $data['description'] ?? null,
            'remarks' => $data['remarks'] ?? null,
            'vst_raw_minutes' => $this->valueParser->parseVstToMinutes($data['vst'] ?? null),
            'start_minute' => $start,
            'finish_minute' => $finish,
            'duration_minutes' => $durasi['minutes'],
            'is_duration_valid' => $durasi['valid'],
            'duration_anomaly' => $durasi['anomaly'],
            'carried_fields' => [],
            'parse_notes' => [],
        ];
    }

    /**
     * TimePicker Filament mengirim "HH:MM:SS"; ValueParser menerima "HH:MM". Detik dipotong di sini.
     */
    private function parseTime(mixed $value): ?int
    {
        if (is_string($value) && preg_match('/^\d{1,2}:\d{2}:\d{2}$/', trim($value)) === 1) {
            $value = substr(trim($value), 0, 5);
        }

        return $this->valueParser->parseTimeToMinutes($value);
    }

    /**
     * @param  list<array<string, mixed>>  $logs
     */
    private function persist(Import $import, array $logs): void
    {
        $this->persister->persist($import, $this->enricher->enrich($logs)->all(), []);
    }
}
