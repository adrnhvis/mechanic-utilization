<?php

namespace Tests\Feature\Import;

use App\Enums\ImportStatus;
use App\Models\Import;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\Import\ImportPersister;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportPersisterTest extends TestCase
{
    use RefreshDatabase;

    private function buatImport(string $hash, bool $aktifDulu = false): Import
    {
        $user = User::factory()->create();

        return Import::query()->create([
            'user_id' => $user->id,
            'original_filename' => "daily-{$hash}.xlsx",
            'stored_path' => "imports/2026/11/{$hash}.xlsx",
            'file_hash' => str_pad($hash, 64, '0'),
            'period_year' => 2026,
            'period_month' => 11,
            'status' => ImportStatus::Queued,
            'is_active' => false,
        ]);
    }

    private function log(int $baris, string $mo = '201961600101'): array
    {
        return [
            'sheet_name' => '01',
            'excel_row' => $baris,
            'work_date' => CarbonImmutable::create(2026, 11, 1),
            'shift' => 'morning',
            'mechanic_raw' => 'MP',
            'unit_number' => 'RTP0168',
            'mo_number' => $mo,
            'job_category' => 'Repair',
            'description' => 'Check brake',
            'remarks' => null,
            'vst_raw_minutes' => 180,
            'start_minute' => 420,
            'finish_minute' => 480,
            'duration_minutes' => 60,
            'is_duration_valid' => true,
            'carried_fields' => ['date'],
            'mechanic_id' => null,
            'mechanic_unknown' => false,
            'mechanic_code' => 'MP',
            'shift_raw' => 'morning',
            'start_at' => CarbonImmutable::create(2026, 11, 1, 7, 0),
            'finish_at' => CarbonImmutable::create(2026, 11, 1, 8, 0),
            'status_hit' => null,
            'pending_reason_hit' => null,
            'is_waiting_travel' => false,
            'row_key' => '01-'.$baris,
        ];
    }

    public function test_simpan_work_log_dan_tandai_import_aktif(): void
    {
        $import = $this->buatImport('aaa1');

        $hasil = app(ImportPersister::class)->persist($import, [$this->log(6), $this->log(7)]);

        $this->assertSame(2, WorkLog::query()->where('import_id', $import->id)->count());
        $this->assertTrue($hasil->is_active);
        $this->assertSame(ImportStatus::Completed, $hasil->status);
    }

    public function test_import_baru_menonaktifkan_import_lama_periode_sama(): void
    {
        $lama = $this->buatImport('aaa2');
        app(ImportPersister::class)->persist($lama, [$this->log(6)]);

        $baru = $this->buatImport('aaa3');
        app(ImportPersister::class)->persist($baru, [$this->log(6), $this->log(7)]);

        $this->assertFalse($lama->refresh()->is_active);
        $this->assertTrue($baru->refresh()->is_active);
    }

    public function test_gagal_di_tengah_transaksi_import_lama_tetap_utuh(): void
    {
        $lama = $this->buatImport('bbb1');
        app(ImportPersister::class)->persist($lama, [$this->log(6), $this->log(7)]);

        $baru = $this->buatImport('bbb2');

        // Baris kedua dibuat tidak valid (kolom wajib null) untuk memicu kegagalan insert.
        $rusak = $this->log(6);
        $rusak['excel_row'] = null;

        try {
            app(ImportPersister::class)->persist($baru, [$this->log(6), $rusak]);
            $this->fail('Seharusnya gagal.');
        } catch (\Throwable) {
            // diharapkan
        }

        $this->assertTrue($lama->refresh()->is_active, 'Import lama harus tetap aktif.');
        $this->assertSame(2, WorkLog::query()->where('import_id', $lama->id)->count(), 'Data lama harus utuh.');
        $this->assertSame(0, WorkLog::query()->where('import_id', $baru->id)->count(), 'Data baru harus di-rollback.');
    }

    public function test_insert_dipecah_per_500_baris(): void
    {
        $import = $this->buatImport('ccc1');
        $logs = [];
        for ($i = 1; $i <= 1200; $i++) {
            $logs[] = $this->log($i);
        }

        app(ImportPersister::class)->persist($import, $logs);

        $this->assertSame(1200, WorkLog::query()->where('import_id', $import->id)->count());
    }
}
