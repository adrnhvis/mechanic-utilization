<?php

namespace Tests\Feature\Anomalies;

use App\Enums\AnomalyCode;
use App\Enums\ImportStatus;
use App\Enums\Severity;
use App\Filament\Resources\Anomalies\AnomalyResource;
use App\Filament\Resources\Anomalies\Pages\ListAnomalies;
use App\Models\Anomaly;
use App\Models\Import;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AnomalyResourceTest extends TestCase
{
    use RefreshDatabase;

    private function import(bool $aktif, string $hash): Import
    {
        return Import::query()->create([
            'user_id' => User::factory()->create()->id, 'original_filename' => "imp-{$hash}.xlsx",
            'stored_path' => "imports/{$hash}.xlsx", 'file_hash' => str_repeat($hash, 64),
            'period_year' => 2026, 'period_month' => 11, 'status' => ImportStatus::Completed, 'is_active' => $aktif,
        ]);
    }

    private function anomali(Import $import, AnomalyCode $kode, int $baris = 6): Anomaly
    {
        return Anomaly::query()->create([
            'import_id' => $import->id, 'code' => $kode->value, 'severity' => $kode->severity()->value,
            'sheet_name' => '01', 'excel_row' => $baris, 'work_date' => '2026-11-01',
            'message' => 'pesan uji', 'context' => null,
        ]);
    }

    public function test_halaman_anomali_bisa_dibuka(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/anomalies')->assertOk();
    }

    public function test_hanya_import_aktif_yang_tampil_secara_default(): void
    {
        $this->actingAs(User::factory()->create());
        $aktif = $this->anomali($this->import(true, 'a'), AnomalyCode::UnknownShift);
        $lama = $this->anomali($this->import(false, 'b'), AnomalyCode::UnknownShift);

        Livewire::test(ListAnomalies::class)
            ->assertCanSeeTableRecords([$aktif])
            ->assertCanNotSeeTableRecords([$lama]);
    }

    public function test_filter_kode_hanya_menampilkan_kode_itu(): void
    {
        $this->actingAs(User::factory()->create());
        $import = $this->import(true, 'c');
        $shift = $this->anomali($import, AnomalyCode::UnknownShift);
        $durasi = $this->anomali($import, AnomalyCode::NegativeDuration, 7);

        Livewire::test(ListAnomalies::class)
            ->filterTable('code', [AnomalyCode::UnknownShift->value])
            ->assertCanSeeTableRecords([$shift])
            ->assertCanNotSeeTableRecords([$durasi]);
    }

    public function test_url_for_membentuk_query_table_filters(): void
    {
        $url = AnomalyResource::urlFor(code: 'EXCEEDS_MAX_SHIFT_HOURS', year: 2026, month: 11);

        $this->assertStringContainsString('tableFilters', $url);
        $this->assertStringContainsString('EXCEEDS_MAX_SHIFT_HOURS', $url);
    }

    public function test_severity_dari_kode_sesuai_katalog(): void
    {
        $this->assertSame(Severity::Error, AnomalyCode::NegativeDuration->severity());
        $this->assertSame(Severity::Warning, AnomalyCode::HoursWithoutMo->severity());
    }

    public function test_ac_06_1_kartu_kode_cocok_dengan_jumlah_golden(): void
    {
        $import = $this->import(true, 'g');
        $this->anomali($import, AnomalyCode::HeaderNotFound);
        $this->anomali($import, AnomalyCode::UnknownShift);
        $this->anomali($import, AnomalyCode::NegativeDuration);
        $this->anomali($import, AnomalyCode::NegativeDuration, 7);
        $this->anomali($import, AnomalyCode::HoursWithoutMo);

        $jumlah = Anomaly::query()->whereHas('import', fn ($q) => $q->where('is_active', true))
            ->get()->groupBy(fn (Anomaly $a) => $a->code->value)->map->count();

        $this->assertSame(1, $jumlah['HEADER_NOT_FOUND']);
        $this->assertSame(2, $jumlah['NEGATIVE_DURATION']);
        $this->assertSame(1, $jumlah['HOURS_WITHOUT_MO']);
        $this->assertFalse($jumlah->has('EXCEEDS_MAX_SHIFT_HOURS'), 'Kode tanpa kejadian tidak punya kartu jumlah.');
    }
}
