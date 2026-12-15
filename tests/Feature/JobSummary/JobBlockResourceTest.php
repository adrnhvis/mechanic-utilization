<?php

namespace Tests\Feature\JobSummary;

use App\Filament\Resources\JobBlocks\Pages\ListJobBlocks;
use App\Models\JobBlock;
use App\Models\Mechanic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class JobBlockResourceTest extends TestCase
{
    use RefreshDatabase;

    private function blok(string $tanggal, string $kodeMekanik, string $kode): JobBlock
    {
        $mekanik = Mechanic::query()->firstOrCreate(['code' => $kodeMekanik], [
            'name' => $kodeMekanik, 'name_normalized' => strtolower($kodeMekanik), 'is_registered' => true,
        ]);

        return JobBlock::query()->create([
            'job_block_code' => $kode,
            'display_job_id' => substr($tanggal, 8, 2).'|S1|'.$kodeMekanik.'|1',
            'work_date' => $tanggal,
            'period_year' => 2026,
            'period_month' => 11,
            'shift' => 'morning',
            'mechanic_id' => $mekanik->id,
            'mo_number' => '2019616'.substr($kode, -5),
            'seq' => 1,
            'entry_count' => 1,
            'total_minutes' => 300,
            'vst_excel_count' => 0,
            'exceeds_shift_limit' => false,
        ]);
    }

    public function test_halaman_job_summary_bisa_dibuka(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/job-blocks')->assertOk();
    }

    public function test_ac_05_1_jumlah_baris_sama_dengan_jumlah_job_blocks(): void
    {
        $this->actingAs(User::factory()->create());
        $this->blok('2026-11-05', 'MP', '2026-11-05|S1|MP|A|1');
        $this->blok('2026-11-05', 'AR', '2026-11-05|S1|AR|B|1');
        $this->blok('2026-11-06', 'MP', '2026-11-06|S1|MP|C|1');

        Livewire::test(ListJobBlocks::class)
            ->assertCountTableRecords(JobBlock::query()->count());
    }

    public function test_ac_05_2_filter_tanggal_dan_mekanik(): void
    {
        $this->actingAs(User::factory()->create());
        $mp = $this->blok('2026-11-05', 'MP', '2026-11-05|S1|MP|A|1');
        $this->blok('2026-11-05', 'AR', '2026-11-05|S1|AR|B|1');
        $this->blok('2026-11-06', 'MP', '2026-11-06|S1|MP|C|1');

        Livewire::test(ListJobBlocks::class)
            ->filterTable('mechanic_id', $mp->mechanic_id)
            ->assertCanSeeTableRecords([$mp]);
    }

    public function test_ac_05_3_edit_vst_dengan_koma_menjadi_150_menit(): void
    {
        $this->actingAs(User::factory()->create());
        $blok = $this->blok('2026-11-05', 'MP', '2026-11-05|S1|MP|A|1');

        Livewire::test(ListJobBlocks::class)
            ->callTableAction('editVst', $blok, data: ['hours' => '2,5'])
            ->assertHasNoTableActionErrors();

        $this->assertSame(150, $blok->refresh()->vst_manual_minutes);
    }

    public function test_ac_05_6_edit_vst_100_ditolak(): void
    {
        $this->actingAs(User::factory()->create());
        $blok = $this->blok('2026-11-05', 'MP', '2026-11-05|S1|MP|A|1');

        Livewire::test(ListJobBlocks::class)
            ->callTableAction('editVst', $blok, data: ['hours' => '100'])
            ->assertNotified('VST harus antara 0,1 dan 99,9 jam.');

        $this->assertNull($blok->refresh()->vst_manual_minutes);
    }

    public function test_ac_05_2_filter_tanggal_spesifik_hanya_menampilkan_tanggal_itu(): void
    {
        $this->actingAs(User::factory()->create());
        $tanggal5 = $this->blok('2026-11-05', 'MP', '2026-11-05|S1|MP|A|1');
        $tanggal6 = $this->blok('2026-11-06', 'MP', '2026-11-06|S1|MP|C|1');

        Livewire::test(ListJobBlocks::class)
            ->filterTable('tanggal_spesifik', ['work_date' => '2026-11-05'])
            ->assertCanSeeTableRecords([$tanggal5])
            ->assertCanNotSeeTableRecords([$tanggal6]);
    }

    public function test_halaman_view_blok_menampilkan_ringkasan_dan_tidak_error(): void
    {
        $this->actingAs(User::factory()->create());
        $blok = $this->blok('2026-11-05', 'MP', '2026-11-05|S1|MP|A|1');

        $this->get('/admin/job-blocks/'.$blok->id)
            ->assertOk()
            ->assertSee('Ringkasan Blok')
            ->assertSee($blok->display_job_id)
            ->assertSee($blok->job_block_code);
    }

    public function test_tidak_ada_tombol_create_langsung_di_job_summary(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ListJobBlocks::class)
            ->assertActionDoesNotExist('create');
    }
}
