<?php

namespace Tests\Feature\Import;

use App\Enums\ImportStatus;
use App\Jobs\ProcessImportJob;
use App\Models\Import;
use App\Models\Mechanic;
use App\Models\User;
use App\Models\WorkLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ProcessImportJobTest extends TestCase
{
    use RefreshDatabase;

    private string $storedPath = 'imports/2026/11/golden.xlsx';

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

    private function buatImport(): Import
    {
        $user = User::factory()->create();

        return Import::query()->create([
            'user_id' => $user->id,
            'original_filename' => 'golden-2026-11.xlsx',
            'stored_path' => $this->storedPath,
            'file_hash' => str_repeat('a', 64),
            'period_year' => 2026,
            'period_month' => 11,
            'status' => ImportStatus::Queued,
        ]);
    }

    public function test_golden_fixture_diproses_sampai_status_final(): void
    {
        $import = $this->buatImport();

        ProcessImportJob::dispatchSync($import->id);

        $import->refresh();
        $this->assertContains($import->status, [ImportStatus::Completed, ImportStatus::CompletedWithWarnings]);
        $this->assertNull($import->error_message);
        $this->assertTrue($import->is_active);
        $this->assertGreaterThan(0, WorkLog::query()->where('import_id', $import->id)->count());
    }

    public function test_sheet_01_sampai_03_cocok_dengan_expected(): void
    {
        $expected = json_decode(file_get_contents(base_path('tests/Fixtures/golden-2026-11.expected.json')), true, 512, JSON_THROW_ON_ERROR);
        $import = $this->buatImport();
        ProcessImportJob::dispatchSync($import->id);

        foreach ($expected['sheets'] as $nama => $harapan) {
            $logs = WorkLog::query()->where('import_id', $import->id)->where('sheet_name', $nama)->get();

            $this->assertSame($harapan['baris_data'], $logs->count(), "baris_data sheet {$nama}");
            $this->assertSame($harapan['tanpa_mo'], $logs->whereNull('mo_number')->count(), "tanpa_mo sheet {$nama}");
            $this->assertSame($harapan['mo_unik'], $logs->whereNotNull('mo_number')->pluck('mo_number')->unique()->count(), "mo_unik sheet {$nama}");
        }
    }

    public function test_mekanik_tercatat_dari_sheet_mekanik(): void
    {
        $import = $this->buatImport();
        ProcessImportJob::dispatchSync($import->id);

        $this->assertSame('Mulani P Manullang', Mechanic::query()->where('code', 'MP')->value('name'));
    }

    public function test_file_rusak_menandai_import_gagal(): void
    {
        File::put(storage_path('app/private/'.$this->storedPath), 'bukan excel');
        $import = $this->buatImport();

        ProcessImportJob::dispatchSync($import->id);

        $import->refresh();
        $this->assertSame(ImportStatus::Failed, $import->status);
        $this->assertNotEmpty($import->error_message);
        $this->assertStringNotContainsString('Exception', $import->error_message, 'Pesan untuk SOH tidak boleh berisi stack trace.');
    }
}
