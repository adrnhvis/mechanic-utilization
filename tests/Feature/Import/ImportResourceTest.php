<?php

namespace Tests\Feature\Import;

use App\Enums\ImportStatus;
use App\Filament\Resources\Imports\Pages\CreateImport;
use App\Filament\Resources\Imports\Pages\ListImports;
use App\Jobs\ProcessImportJob;
use App\Models\Import;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ImportResourceTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
        Storage::fake('local');
    }

    public function test_halaman_detail_import_menampilkan_ringkasan_hasil(): void
    {
        $import = Import::query()->create([
            'user_id' => $this->user->id,
            'original_filename' => 'daily-report-2026-11.xlsx',
            'stored_path' => 'imports/2026/11/daily-report-2026-11.xlsx',
            'file_hash' => str_repeat('c', 64),
            'period_year' => 2026,
            'period_month' => 11,
            'status' => ImportStatus::CompletedWithWarnings,
            'is_active' => true,
            'sheets_read' => 30,
            'rows_read' => 553,
            'work_logs_created' => 553,
            'blocks_created' => 276,
            'anomaly_count' => 86,
            'warnings' => ['Sheet 20: header tidak ditemukan: Mekanik'],
            'started_at' => now()->subSeconds(4),
            'finished_at' => now(),
            'duration_ms' => 4000,
        ]);

        $this->get("/admin/imports/{$import->id}")
            ->assertOk()
            ->assertSee('Ringkasan Import')
            ->assertSee('daily-report-2026-11.xlsx')
            ->assertSee('November 2026')
            ->assertSee('Selesai dengan peringatan')
            ->assertSee('Hasil Impor')
            ->assertSee('276')
            ->assertSee('Sheet 20: header tidak ditemukan: Mekanik')
            ->assertSee('Unggah Daily Report');
    }

    public function test_halaman_daftar_import_bisa_dibuka(): void
    {
        $this->get('/admin/imports')->assertOk();
    }

    public function test_halaman_daftar_menampilkan_kondisi_kosong(): void
    {
        Livewire::test(ListImports::class)
            ->assertSee('Belum ada import');
    }

    public function test_unggah_xlsx_membuat_import_dan_dispatch_job(): void
    {
        Bus::fake();

        $berkas = UploadedFile::fake()->create('daily-report.xlsx', 10, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        Livewire::test(CreateImport::class)
            ->fillForm([
                'berkas' => $berkas,
                'period_month' => 11,
                'period_year' => 2026,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $import = Import::query()->first();
        $this->assertNotNull($import);
        $this->assertSame(ImportStatus::Queued, $import->status);
        $this->assertSame(11, $import->period_month);
        $this->assertSame(64, strlen($import->file_hash));
        Bus::assertDispatched(ProcessImportJob::class);
    }

    public function test_file_xls_ditolak(): void
    {
        Bus::fake();

        $berkas = UploadedFile::fake()->create('lama.xls', 10, 'application/vnd.ms-excel');

        Livewire::test(CreateImport::class)
            ->fillForm(['berkas' => $berkas, 'period_month' => 11, 'period_year' => 2026])
            ->call('create')
            ->assertHasFormErrors(['berkas']);

        $this->assertSame(0, Import::query()->count());
        Bus::assertNotDispatched(ProcessImportJob::class);
    }

    public function test_file_di_atas_20mb_ditolak(): void
    {
        Bus::fake();

        $berkas = UploadedFile::fake()->create('besar.xlsx', 20481, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        Livewire::test(CreateImport::class)
            ->fillForm(['berkas' => $berkas, 'period_month' => 11, 'period_year' => 2026])
            ->call('create')
            ->assertHasFormErrors(['berkas']);

        $this->assertSame(0, Import::query()->count());
    }
}
