<?php

namespace Tests\Feature\JobSummary;

use App\Enums\VstSource;
use App\Models\JobBlock;
use App\Models\Mechanic;
use App\Models\User;
use App\Services\Blocks\VstEditor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class VstEditorTest extends TestCase
{
    use RefreshDatabase;

    private function blok(?int $excelMinutes = null): JobBlock
    {
        $mekanik = Mechanic::query()->create(['code' => 'MP', 'name' => 'Mulani P Manullang', 'name_normalized' => 'mulani p manullang', 'is_registered' => true]);

        return JobBlock::query()->create([
            'job_block_code' => '2026-11-05|S1|MP|201961600001|1',
            'display_job_id' => '05|S1|MP|1',
            'work_date' => '2026-11-05',
            'period_year' => 2026,
            'period_month' => 11,
            'shift' => 'morning',
            'mechanic_id' => $mekanik->id,
            'mo_number' => '201961600001',
            'seq' => 1,
            'entry_count' => 1,
            'total_minutes' => 300,
            'vst_excel_minutes' => $excelMinutes,
            'vst_excel_count' => $excelMinutes === null ? 0 : 1,
            'exceeds_shift_limit' => false,
        ]);
    }

    public function test_ac_05_3_input_koma_menjadi_150_menit_sumber_manual_dan_tercatat(): void
    {
        $user = User::factory()->create();
        $block = $this->blok();

        $block = app(VstEditor::class)->set($block, '2,5', $user);

        $this->assertSame(150, $block->vst_manual_minutes);
        $this->assertSame(VstSource::Manual, $block->vstSource());
        $this->assertSame(1, Activity::query()->where('subject_type', JobBlock::class)->where('subject_id', $block->id)->count());
    }

    public function test_ac_05_4_reset_kembali_ke_excel_atau_default(): void
    {
        $user = User::factory()->create();
        $block = $this->blok(excelMinutes: 180);
        app(VstEditor::class)->set($block, '2,5', $user);

        $block = app(VstEditor::class)->reset($block, $user);

        $this->assertNull($block->vst_manual_minutes);
        $this->assertSame(VstSource::Excel, $block->vstSource());
    }

    public function test_reset_tanpa_excel_kembali_ke_default(): void
    {
        $user = User::factory()->create();
        $block = $this->blok();
        app(VstEditor::class)->set($block, '2,5', $user);

        $block = app(VstEditor::class)->reset($block, $user);

        $this->assertSame(VstSource::Default, $block->vstSource());
    }
}
