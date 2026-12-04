<?php

namespace Tests\Feature\Anomalies;

use App\Enums\AnomalyCode;
use App\Enums\ImportStatus;
use App\Filament\Widgets\AnomalyCountsByCode;
use App\Models\Anomaly;
use App\Models\Import;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AnomalyCountsWidgetTest extends TestCase
{
    use RefreshDatabase;

    public function test_kartu_nol_menampilkan_ok_dan_kartu_ada_isi_menampilkan_jumlah(): void
    {
        $this->actingAs(User::factory()->create());
        $import = Import::query()->create([
            'user_id' => User::factory()->create()->id, 'original_filename' => 'x.xlsx', 'stored_path' => 'x.xlsx',
            'file_hash' => str_repeat('h', 64), 'period_year' => 2026, 'period_month' => 11,
            'status' => ImportStatus::Completed, 'is_active' => true,
        ]);
        Anomaly::query()->create(['import_id' => $import->id, 'code' => AnomalyCode::UnknownShift->value, 'severity' => 'error', 'message' => 'x', 'sheet_name' => '07', 'excel_row' => 170, 'work_date' => '2026-11-07']);

        Livewire::test(AnomalyCountsByCode::class)
            ->assertSee('0 - OK')
            ->assertSee('Shift Tidak Dikenal');
    }
}
