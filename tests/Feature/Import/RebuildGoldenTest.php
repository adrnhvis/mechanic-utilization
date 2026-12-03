<?php

namespace Tests\Feature\Import;

use App\Enums\ImportStatus;
use App\Jobs\ProcessImportJob;
use App\Models\DailyWorkload;
use App\Models\Import;
use App\Models\JobBlock;
use App\Models\User;
use App\Models\WorkLog;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Golden hasil FEAT-04: blok, status MO, dan daily_workloads dari fixture.
 */
class RebuildGoldenTest extends TestCase
{
    use RefreshDatabase;

    private string $storedPath = 'imports/2026/11/rebuild-golden.xlsx';

    protected function setUp(): void
    {
        parent::setUp();
        $dest = storage_path('app/private/'.$this->storedPath);
        File::ensureDirectoryExists(dirname($dest));
        File::copy(base_path('tests/Fixtures/golden-2026-11.xlsx'), $dest);
    }

    protected function tearDown(): void
    {
        File::delete(storage_path('app/private/'.$this->storedPath));
        parent::tearDown();
    }

    private function jalankanImport(): Import
    {
        $user = User::factory()->create();
        $import = Import::query()->create([
            'user_id' => $user->id, 'original_filename' => 'golden.xlsx', 'stored_path' => $this->storedPath,
            'file_hash' => str_repeat('b', 64), 'period_year' => 2026, 'period_month' => 11, 'status' => ImportStatus::Queued,
        ]);
        ProcessImportJob::dispatchSync($import->id);

        return $import->refresh();
    }

    public function test_ac_04_1_total_menit_blok_pertama_sesuai_hitungan_tangan(): void
    {
        $this->jalankanImport();

        $blok = JobBlock::query()->where('job_block_code', '2026-11-01|S1|MP|201961600101|1')->first();

        $this->assertNotNull($blok, 'Blok MP MO 201961600101 harus ada.');
        $this->assertSame(340, $blok->total_minutes, '71 + 160 + 109 (hitungan tangan dari sel).');
        $this->assertSame('01|S1|MP|1', $blok->display_job_id);
        $this->assertSame(3, $blok->entry_count);
    }

    public function test_ac_04_2_mo_sama_dipisah_baris_kosong_menjadi_satu_blok(): void
    {
        $this->jalankanImport();

        $blok = JobBlock::query()->where('job_block_code', '2026-11-01|S1|MP|201961600101|1')->first();

        $this->assertSame(1, JobBlock::query()->where('mo_number', '201961600101')->whereDate('work_date', '2026-11-01')->count());
        $this->assertSame(3, $blok->entry_count);
    }

    public function test_ac_04_9_daily_workloads_30_baris_dan_tanggal_kosong_tanpa_data(): void
    {
        $this->jalankanImport();

        $this->assertSame(30, DailyWorkload::query()->count());
        $this->assertSame(1, DailyWorkload::query()->where('has_data', true)->whereDate('work_date', '2026-11-01')->count());
    }

    public function test_ac_04_9_fitur_hari_1_dan_2_sesuai_blok_dan_log(): void
    {
        $this->jalankanImport();

        $hari1 = DailyWorkload::query()->whereDate('work_date', '2026-11-01')->first();

        $this->assertSame(10, $hari1->active_mo_count, 'MO aktif tanggal 1 = 10 (sesuai expected.json).');
        $this->assertSame(WorkLog::query()->whereDate('work_date', '2026-11-01')->where('duration_minutes', '>', 0)->sum('duration_minutes'), $hari1->recorded_minutes);
        $this->assertSame(1440 * 0 + 2 * 480 * 3, $hari1->billed_minutes, 'Billed = 2 mekanik x 480 menit x 3 shift.');
    }

    public function test_status_mo_terkini_dibentuk_untuk_setiap_mo(): void
    {
        $this->jalankanImport();

        $this->assertGreaterThan(0, WorkOrder::query()->count());
        $this->assertSame(0, WorkOrder::query()->whereNull('current_status')->count());
    }

    public function test_anomali_golden_sesuai_jumlah_terverifikasi(): void
    {
        $import = $this->jalankanImport();

        $jumlah = $import->anomalies()->get()->groupBy(fn ($a) => $a->code->value)->map->count()->all();

        // Angka di bawah diverifikasi dari sel fixture (lihat catatan PR).
        $this->assertSame(1, $jumlah['HEADER_NOT_FOUND'] ?? 0, 'Sheet 13 tanpa Finish (kasus 9).');
        $this->assertSame(1, $jumlah['UNKNOWN_SHIFT'] ?? 0, 'Sheet 07 shift "Siang" (kasus 8).');
        $this->assertSame(2, $jumlah['NEGATIVE_DURATION'] ?? 0, 'Kasus 5 dan S2 overnight terbalik di generator.');
        $this->assertSame(3, $jumlah['HOURS_WITHOUT_MO'] ?? 0, 'MO "-" pada sheet 01, 02, 03 (kasus 2, 3, 4).');
        $this->assertSame(37, $jumlah['EXCEEDS_MAX_SHIFT_HOURS'] ?? 0, 'Dihitung ulang dari fixture: 37 kombinasi melebihi 480 menit.');
    }
}
