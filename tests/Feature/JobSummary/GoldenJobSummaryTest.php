<?php

namespace Tests\Feature\JobSummary;

use App\Enums\ImportStatus;
use App\Filament\Resources\JobBlocks\Pages\ListJobBlocks;
use App\Jobs\ProcessImportJob;
use App\Models\Import;
use App\Models\JobBlock;
use App\Models\User;
use App\Support\Format;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class GoldenJobSummaryTest extends TestCase
{
    use RefreshDatabase;

    private string $storedPath = 'imports/2026/11/js-golden.xlsx';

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

    public function test_ac_05_1_jumlah_baris_list_sama_dengan_job_blocks_golden(): void
    {
        $user = User::factory()->create();
        $import = Import::query()->create([
            'user_id' => $user->id, 'original_filename' => 'golden.xlsx', 'stored_path' => $this->storedPath,
            'file_hash' => str_repeat('d', 64), 'period_year' => 2026, 'period_month' => 11, 'status' => ImportStatus::Queued,
        ]);
        ProcessImportJob::dispatchSync($import->id);
        $this->actingAs($user);

        $jumlah = JobBlock::query()->count();
        $this->assertGreaterThan(0, $jumlah);

        Livewire::test(ListJobBlocks::class)->assertCountTableRecords($jumlah);
    }

    public function test_efisiensi_blok_golden_sesuai_hitungan_tangan(): void
    {
        // Blok MP 01 Nov: total 340 menit, VST Excel 570 menit -> efisiensi 570/340 = 167,6% (tidak dibatasi 100%, R-10).
        $user = User::factory()->create();
        $import = Import::query()->create([
            'user_id' => $user->id, 'original_filename' => 'golden.xlsx', 'stored_path' => $this->storedPath,
            'file_hash' => str_repeat('e', 64), 'period_year' => 2026, 'period_month' => 11, 'status' => ImportStatus::Queued,
        ]);
        ProcessImportJob::dispatchSync($import->id);

        $blok = JobBlock::query()->where('job_block_code', '2026-11-01|S1|MP|201961600101|1')->firstOrFail();

        $this->assertSame(340, $blok->total_minutes);
        $this->assertSame(570, $blok->effectiveVstMinutes(180));
        $this->assertSame(16765, Format::ratioBasisPoints(570, 340) ?? 0, '570 / 340 = 1,67647 -> 16765 bp.');
    }
}
