<?php

namespace App\Console\Commands;

use App\Services\Synthetic\DailyReportGenerator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:generate-daily-report {year : Tahun, mis. 2026} {month : Bulan 1-12} {--seed=42 : Seed RNG} {--dirty : Sisipkan kasus kotor} {--out=storage/app/synthetic : Folder keluaran}')]
#[Description('Membuat Daily Report .xlsx sintetis untuk pengujian dan demo')]
class GenerateDailyReport extends Command
{
    public function handle(DailyReportGenerator $generator): int
    {
        $year = (int) $this->argument('year');
        $month = (int) $this->argument('month');

        if ($month < 1 || $month > 12) {
            $this->error('Bulan harus 1 sampai 12.');

            return self::FAILURE;
        }

        $out = $this->resolveOutputFolder((string) $this->option('out'));

        if (! is_dir($out) && ! mkdir($out, 0775, true) && ! is_dir($out)) {
            $this->error("Gagal membuat folder {$out}.");

            return self::FAILURE;
        }

        $file = sprintf('%s/daily-report-%04d-%02d.xlsx', $out, $year, $month);

        $result = $generator->generate(
            year: $year,
            month: $month,
            seed: (int) $this->option('seed'),
            dirty: (bool) $this->option('dirty'),
            outPath: $file,
        );

        $this->info("Dibuat: {$result['path']}");
        $this->line("Sheet tanggal + Mekanik: {$result['sheets']}");
        $this->line("Baris data: {$result['rows']}");

        foreach ($result['patterns'] as $pattern => $count) {
            $this->line("Pola {$pattern}: {$count} hari");
        }

        if ($result['dirty_cases'] !== []) {
            $this->newLine();
            $this->comment('Kasus kotor:');

            foreach ($result['dirty_cases'] as $case) {
                $this->line("  - {$case}");
            }
        }

        return self::SUCCESS;
    }

    /**
     * Path absolut dipakai apa adanya; path relatif dihitung dari root proyek.
     */
    private function resolveOutputFolder(string $option): string
    {
        $normalized = rtrim(str_replace('\\', '/', $option), '/');

        if ($this->isAbsolutePath($normalized)) {
            return $normalized;
        }

        return rtrim(str_replace('\\', '/', base_path($normalized)), '/');
    }

    private function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/') || preg_match('#^[A-Za-z]:/#', $path) === 1;
    }
}
