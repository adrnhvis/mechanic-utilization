<?php

namespace Tests\Feature\Import;

use App\Enums\ImportStatus;
use App\Jobs\ProcessImportJob;
use App\Jobs\ReevaluateShiftLimitJob;
use App\Models\Anomaly;
use App\Models\Import;
use App\Models\JobBlock;
use App\Models\User;
use App\Services\Settings\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ReevaluateAndVstTest extends TestCase
{
    use RefreshDatabase;

    private string $storedPath = 'imports/2026/11/vst-test.xlsx';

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

    private function buatDanJalankan(string $hash): Import
    {
        $user = User::factory()->create();
        $import = Import::query()->create([
            'user_id' => $user->id, 'original_filename' => 'golden.xlsx', 'stored_path' => $this->storedPath,
            'file_hash' => str_repeat($hash, 64), 'period_year' => 2026, 'period_month' => 11, 'status' => ImportStatus::Queued,
        ]);
        ProcessImportJob::dispatchSync($import->id);

        return $import->refresh();
    }

    public function test_ac_04_3_vst_manual_tetap_setelah_re_import_file_sama(): void
    {
        $this->buatDanJalankan('a');

        JobBlock::query()
            ->where('job_block_code', '2026-11-01|S1|MP|201961600101|1')
            ->firstOrFail()
            ->forceFill(['vst_manual_minutes' => 150])
            ->save();

        $this->buatDanJalankan('b');

        $setelah = JobBlock::query()->where('job_block_code', '2026-11-01|S1|MP|201961600101|1')->first();

        $this->assertNotNull($setelah, 'Blok harus ada lagi setelah re-import file sama.');
        $this->assertSame(150, $setelah->vst_manual_minutes, 'VST manual harus dipulihkan (AC-04-3).');
    }

    public function test_ac_04_10_mengubah_batas_shift_menghapus_dan_menghitung_ulang_anomali(): void
    {
        $import = $this->buatDanJalankan('c');
        $sebelum = Anomaly::query()->where('import_id', $import->id)->where('code', 'EXCEEDS_MAX_SHIFT_HOURS')->count();
        $this->assertSame(37, $sebelum);

        // Batas dinaikkan dari 480 ke 600 menit: pelanggaran di bawah 600 hilang.
        $setting = app(SettingsRepository::class)->current();
        $setting->update(['minutes_per_shift' => 600]);

        (new ReevaluateShiftLimitJob)->handle(app(SettingsRepository::class));

        $sesudah = Anomaly::query()->where('import_id', $import->id)->where('code', 'EXCEEDS_MAX_SHIFT_HOURS')->count();
        $this->assertLessThan($sebelum, $sesudah);
        $this->assertGreaterThanOrEqual(0, $sesudah);
    }
}
