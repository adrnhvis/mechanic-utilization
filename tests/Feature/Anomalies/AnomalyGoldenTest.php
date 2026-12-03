<?php

namespace Tests\Feature\Anomalies;

use App\Enums\ImportStatus;
use App\Jobs\ProcessImportJob;
use App\Models\Import;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AnomalyGoldenTest extends TestCase
{
    use RefreshDatabase;

    private string $storedPath = 'imports/2026/11/anomali-golden.xlsx';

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

    public function test_kartu_jumlah_golden_sesuai_angka_terverifikasi(): void
    {
        $user = User::factory()->create();
        $import = Import::query()->create([
            'user_id' => $user->id, 'original_filename' => 'golden.xlsx', 'stored_path' => $this->storedPath,
            'file_hash' => str_repeat('f', 64), 'period_year' => 2026, 'period_month' => 11, 'status' => ImportStatus::Queued,
        ]);
        ProcessImportJob::dispatchSync($import->id);

        $jumlah = $import->anomalies()->get()->groupBy(fn ($a) => $a->code->value)->map->count();

        // Angka diverifikasi dari sel fixture (lihat RebuildGoldenTest di FEAT-04).
        $this->assertSame(1, $jumlah['HEADER_NOT_FOUND'] ?? 0);
        $this->assertSame(1, $jumlah['UNKNOWN_SHIFT'] ?? 0);
        $this->assertSame(2, $jumlah['NEGATIVE_DURATION'] ?? 0);
        $this->assertSame(3, $jumlah['HOURS_WITHOUT_MO'] ?? 0);
        $this->assertSame(37, $jumlah['EXCEEDS_MAX_SHIFT_HOURS'] ?? 0);
    }
}
