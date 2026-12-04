<?php

namespace Tests\Feature\Dashboard;

use App\Enums\ImportStatus;
use App\Filament\Widgets\JobEfficiencySummary;
use App\Models\Import;
use App\Models\JobBlock;
use App\Models\Mechanic;
use App\Models\User;
use App\Services\Settings\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class JobEfficiencySummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_efisiensi_dan_vst_default_tampil_sesuai_hitungan(): void
    {
        $this->actingAs(User::factory()->create());
        $import = Import::query()->create([
            'user_id' => User::factory()->create()->id, 'original_filename' => 'je.xlsx', 'stored_path' => 'je.xlsx',
            'file_hash' => str_repeat('j', 64), 'period_year' => 2026, 'period_month' => 11,
            'status' => ImportStatus::Completed, 'is_active' => true,
        ]);
        $mp = Mechanic::query()->create(['code' => 'MP', 'name' => 'MP', 'name_normalized' => 'mp', 'is_registered' => true]);

        // Blok 1: total 340 menit, VST Excel 570 -> efisiensi 570/340.
        // Blok 2: total 300 menit, tanpa VST Excel -> VST Default 180 menit (sumber Default).
        $blok = [
            ['kode' => 'B1', 'total' => 340, 'vst' => 570],
            ['kode' => 'B2', 'total' => 300, 'vst' => null],
        ];
        foreach ($blok as $i => $b) {
            JobBlock::query()->create([
                'job_block_code' => "2026-11-02|S1|MP|{$b['kode']}|1", 'display_job_id' => "02|S1|MP|{$i}",
                'import_id' => $import->id, 'work_date' => '2026-11-02', 'period_year' => 2026, 'period_month' => 11,
                'shift' => 'morning', 'mechanic_id' => $mp->id, 'mo_number' => $b['kode'], 'seq' => 1, 'entry_count' => 1,
                'total_minutes' => $b['total'], 'vst_excel_minutes' => $b['vst'], 'vst_excel_count' => $b['vst'] ? 1 : 0,
                'exceeds_shift_limit' => false,
            ]);
        }
        app(SettingsRepository::class)->current()->update(['day_basis' => 'calendar']);

        // VST efektif = 570 + 180 = 750; jam aktual = 340 + 300 = 640 -> efisiensi 750/640 = 117,19% (tampil 117,2%).
        // VST Default = 180 dari 750 = 24,00% (tampil 24,0%). Persen di UI memakai 1 desimal (FEAT-08 bagian c).
        Livewire::test(JobEfficiencySummary::class, ['pageFilters' => ['year' => 2026, 'month' => 11]])
            ->assertSee('117,2%')
            ->assertSee('24,0%')
            ->assertSee('Jumlah blok valid');
    }
}
