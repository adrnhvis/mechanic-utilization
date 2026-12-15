<?php

namespace Tests\Feature\ManualInput;

use App\Enums\ImportSource;
use App\Enums\ImportStatus;
use App\Filament\Resources\WorkLogs\Pages\CreateWorkLog;
use App\Filament\Resources\WorkLogs\Pages\EditWorkLog;
use App\Filament\Resources\WorkLogs\Pages\ListWorkLogs;
use App\Models\DailyWorkload;
use App\Models\Import;
use App\Models\JobBlock;
use App\Models\Mechanic;
use App\Models\User;
use App\Models\WorkLog;
use App\Models\WorkOrder;
use App\Services\Blocks\ManualWorkLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Input kerja manual: satu entri membentuk blok dan seluruh agregat turunannya,
 * serta tidak bisa menyentuh data hasil Excel.
 */
class ManualWorkLogTest extends TestCase
{
    use RefreshDatabase;

    private function mekanik(string $kode = 'MP'): Mechanic
    {
        return Mechanic::query()->create([
            'code' => $kode,
            'name' => 'Mekanik '.$kode,
            'name_normalized' => strtolower($kode),
            'is_registered' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function entri(array $ubah = []): array
    {
        return array_merge([
            'work_date' => '2026-12-05',
            'shift' => 'morning',
            'mechanic_id' => $this->mekanik()->id,
            'mo_number' => 'MO-MANUAL-1',
            'unit_number' => 'RTP0168',
            'job_category' => 'Repair',
            'function_group' => 'Engine',
            'description' => 'Ganti filter oli',
            'remarks' => null,
            'start' => '07:00',
            'finish' => '09:30',
            'vst' => '2,5',
        ], $ubah);
    }

    public function test_simpan_entri_manual_membentuk_blok_dan_agregat(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateWorkLog::class)
            ->fillForm($this->entri())
            ->call('create')
            ->assertHasNoFormErrors();

        $import = Import::query()->sole();
        $this->assertSame(ImportSource::Manual, $import->source);
        $this->assertTrue($import->is_active);
        $this->assertSame(2026, (int) $import->period_year);
        $this->assertSame(12, (int) $import->period_month);

        $log = WorkLog::query()->sole();
        $this->assertSame(150, $log->duration_minutes);
        $this->assertSame(150, $log->vst_raw_minutes);

        $blok = JobBlock::query()->sole();
        $this->assertSame('2026-12-05|S1|MP|MO-MANUAL-1|1', $blok->job_block_code);
        $this->assertSame(150, $blok->total_minutes);
        $this->assertSame($blok->id, $log->refresh()->job_block_id);

        $this->assertSame(1, WorkOrder::query()->where('mo_number', 'MO-MANUAL-1')->count());
        $this->assertSame(5, DailyWorkload::query()->count(), 'Tanggal 1 sampai 5 Desember.');
    }

    public function test_ubah_entri_membangun_ulang_durasi_blok(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateWorkLog::class)
            ->fillForm($this->entri())
            ->call('create')
            ->assertHasNoFormErrors();

        $log = WorkLog::query()->sole();

        Livewire::test(EditWorkLog::class, ['record' => $log->getRouteKey()])
            ->fillForm(['finish' => '10:00'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(180, JobBlock::query()->sole()->total_minutes);
    }

    public function test_hapus_entri_terakhir_membersihkan_agregat_bulan(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateWorkLog::class)
            ->fillForm($this->entri())
            ->call('create')
            ->assertHasNoFormErrors();

        $log = WorkLog::query()->sole();
        app(ManualWorkLogService::class)->delete($log);

        $this->assertSame(0, WorkLog::query()->count());
        $this->assertSame(0, JobBlock::query()->count());
        $this->assertSame(0, WorkOrder::query()->count());
        $this->assertSame(0, DailyWorkload::query()->count());
        $this->assertSame(0, Import::query()->count());
    }

    public function test_data_excel_tidak_tampil_dan_tidak_bisa_diedit(): void
    {
        $this->actingAs(User::factory()->create());
        $mekanik = $this->mekanik();
        $import = Import::query()->create([
            'user_id' => User::factory()->create()->id,
            'source' => ImportSource::Excel->value,
            'original_filename' => 'daily.xlsx',
            'stored_path' => 'imports/2026/12/daily.xlsx',
            'file_hash' => str_repeat('a', 64),
            'period_year' => 2026,
            'period_month' => 12,
            'status' => ImportStatus::Completed,
            'is_active' => true,
        ]);
        $log = WorkLog::query()->create([
            'import_id' => $import->id,
            'sheet_name' => '01',
            'excel_row' => 6,
            'row_seq' => 0,
            'work_date' => '2026-12-05',
            'period_year' => 2026,
            'period_month' => 12,
            'iso_year' => 2026,
            'iso_week' => 49,
            'shift' => 'morning',
            'mechanic_id' => $mekanik->id,
            'mechanic_raw' => $mekanik->code,
            'mo_number' => 'MO-EXCEL-1',
            'duration_minutes' => 60,
            'is_duration_valid' => true,
            'carried_fields' => [],
        ]);

        Livewire::test(ListWorkLogs::class)
            ->assertCanNotSeeTableRecords([$log]);

        $this->get('/admin/work-logs/'.$log->id.'/edit')->assertNotFound();
    }

    public function test_entri_manual_menggantikan_dataset_excel_bulan_yang_sama(): void
    {
        $this->actingAs(User::factory()->create());
        $excel = Import::query()->create([
            'user_id' => User::factory()->create()->id,
            'source' => ImportSource::Excel->value,
            'original_filename' => 'daily.xlsx',
            'stored_path' => 'imports/2026/12/daily.xlsx',
            'file_hash' => str_repeat('c', 64),
            'period_year' => 2026,
            'period_month' => 12,
            'status' => ImportStatus::Completed,
            'is_active' => true,
        ]);

        Livewire::test(CreateWorkLog::class)
            ->fillForm($this->entri())
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertFalse($excel->refresh()->is_active);
        $this->assertSame(ImportSource::Manual, Import::query()->where('is_active', true)->sole()->source);
    }

    public function test_entri_manual_wajib_memiliki_mo(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateWorkLog::class)
            ->fillForm($this->entri(['mo_number' => null]))
            ->call('create')
            ->assertHasFormErrors(['mo_number' => 'required']);

        $this->assertSame(0, WorkLog::query()->count());
    }
}
