<?php

namespace App\Jobs;

use App\Enums\ImportStatus;
use App\Models\Import;
use App\Services\Blocks\WorkLogEnricher;
use App\Services\Import\ImportPersister;
use App\Services\Import\MechanicResolver;
use App\Services\Import\SheetParser;
use App\Services\Import\WorkbookReader;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ProcessImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $backoff = 10;

    public function __construct(public int $importId) {}

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [new WithoutOverlapping('import')];
    }

    public function handle(WorkbookReader $reader, SheetParser $parser, ImportPersister $persister): void
    {
        $import = Import::query()->findOrFail($this->importId);
        $started = microtime(true);
        $import->forceFill(['status' => ImportStatus::Processing, 'started_at' => now()])->save();

        try {
            $sheets = $reader->read(storage_path('app/private/'.$import->stored_path));
            $mechanics = app(MechanicResolver::class);
            $warnings = [];

            foreach ($sheets as $name => $rows) {
                if (WorkbookReader::isMechanicSheet($name)) {
                    $warnings = array_merge($warnings, $this->registerMechanics($rows, $mechanics));
                }
            }

            $logs = [];
            $headerIssues = [];
            $sheetsRead = 0;

            foreach ($sheets as $name => $rows) {
                if (! WorkbookReader::isDateSheet($name)) {
                    continue;
                }

                $day = (int) trim($name);
                $date = CarbonImmutable::create($import->period_year, $import->period_month, 1);

                if ($day < 1 || $day > $date->daysInMonth) {
                    $warnings[] = "Sheet {$name} di luar bulan periode; diabaikan";

                    continue;
                }

                $sheetsRead++;
                $result = $parser->parse($name, $rows, $date->day($day));
                $logs = array_merge($logs, $this->attachMechanics($result['logs'], $mechanics));
                $warnings = array_merge($warnings, $result['warnings']);
                if ($result['header_issue'] !== null) {
                    $headerIssues[] = $result['header_issue'];
                }
            }

            $import->forceFill([
                'sheets_read' => $sheetsRead,
                'rows_read' => count($logs),
                'warnings' => $warnings,
            ])->save();

            $logs = $this->enrichLogs($logs);
            $persister->persist($import, $logs, $headerIssues);

            $import->forceFill([
                'status' => $warnings === [] ? ImportStatus::Completed : ImportStatus::CompletedWithWarnings,
                'finished_at' => now(),
                'duration_ms' => (int) ((microtime(true) - $started) * 1000),
            ])->save();
        } catch (Throwable $e) {
            report($e);
            $import->forceFill([
                'status' => ImportStatus::Failed,
                'error_message' => $this->friendlyMessage($e),
                'finished_at' => now(),
            ])->save();
        }
    }

    /**
     * Melengkapi log dengan start_at, finish_at, status, dan kode mekanik (FEAT-04).
     *
     * @param  list<array<string, mixed>>  $logs
     * @return list<array<string, mixed>>
     */
    private function enrichLogs(array $logs): array
    {
        return app(WorkLogEnricher::class)->enrich($logs)->all();
    }

    /**
     * @param  array<int, array<int, string|null>>  $rows
     * @return list<string>
     */
    private function registerMechanics(array $rows, MechanicResolver $mechanics): array
    {
        $warnings = [];

        foreach ($rows as $r => $cols) {
            if ($r === 1) {
                continue;
            }
            $code = $cols[1] ?? null;
            $name = $cols[2] ?? null;
            if ($code !== null && $name !== null && trim($code) !== '') {
                $warning = $mechanics->registerFromSheet($code, $name);
                if ($warning !== null) {
                    $warnings[] = $warning;
                }
            }
        }

        return $warnings;
    }

    /**
     * @param  list<array<string, mixed>>  $logs
     * @return list<array<string, mixed>>
     */
    private function attachMechanics(array $logs, MechanicResolver $mechanics): array
    {
        return array_map(function (array $log) use ($mechanics): array {
            $resolved = $mechanics->resolve($log['mechanic_raw']);
            $log['mechanic_id'] = $resolved['mechanic_id'] ?? null;
            $log['mechanic_unknown'] = $resolved['unknown'] ?? false;

            return $log;
        }, $logs);
    }

    private function friendlyMessage(Throwable $e): string
    {
        return 'Import gagal: file tidak dapat diproses. Periksa format Daily Report, lalu unggah ulang.';
    }
}
