<?php

namespace Tests\Feature;

use App\Filament\Resources\Mechanics\Pages\CreateMechanic;
use App\Models\Mechanic;
use App\Models\User;
use App\Services\Employees\MechanicCodeGenerator;
use App\Services\Import\MechanicResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MechanicCodeTest extends TestCase
{
    use RefreshDatabase;

    private function buatMekanik(string $code, string $name): Mechanic
    {
        return Mechanic::query()->create([
            'code' => $code,
            'name' => $name,
            'name_normalized' => strtolower($name),
            'is_registered' => true,
        ]);
    }

    public function test_kode_dibuat_dari_inisial_nama(): void
    {
        $generator = app(MechanicCodeGenerator::class);

        $this->assertSame('BS', $generator->generate('Budi Santoso'));
        $this->assertSame('AW', $generator->generate('Andi Wijaya'));
        $this->assertSame('M', $generator->generate('---'));
    }

    public function test_kode_yang_sudah_dipakai_diberi_nomor_urut(): void
    {
        $generator = app(MechanicCodeGenerator::class);
        $this->buatMekanik('BS', 'Budi Santoso');

        $this->assertSame('BS2', $generator->generate('Bambang Surya'));

        $this->buatMekanik('BS2', 'Bambang Surya');

        $this->assertSame('BS3', $generator->generate('Bima Saputra'));
    }

    public function test_form_tambah_mekanik_mengisi_kode_otomatis_dari_nama(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateMechanic::class)
            ->fillForm([
                'name' => 'Budi Santoso',
                'is_registered' => true,
                'buat_akun' => false,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('mechanics', [
            'code' => 'BS',
            'name' => 'Budi Santoso',
        ]);
    }

    public function test_form_tambah_mekanik_memberi_nomor_urut_jika_kode_sudah_dipakai(): void
    {
        $this->actingAs(User::factory()->create());
        $this->buatMekanik('BS', 'Budi Santoso');

        Livewire::test(CreateMechanic::class)
            ->fillForm([
                'name' => 'Bambang Surya',
                'is_registered' => true,
                'buat_akun' => false,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('mechanics', [
            'code' => 'BS2',
            'name' => 'Bambang Surya',
        ]);
    }

    public function test_kode_yang_diisi_manual_tetap_dipakai(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateMechanic::class)
            ->fillForm([
                'code' => 'mj',
                'name' => 'Budi Santoso',
                'is_registered' => true,
                'buat_akun' => false,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('mechanics', [
            'code' => 'MJ',
            'name' => 'Budi Santoso',
        ]);
        $this->assertDatabaseMissing('mechanics', ['code' => 'BS']);
    }

    public function test_impor_tidak_menimpa_nama_jika_kode_sudah_dipakai(): void
    {
        $this->buatMekanik('BS', 'Budi Santoso');

        $resolver = app(MechanicResolver::class);
        $warning = $resolver->registerFromSheet('bs', 'Bambang Surya');

        $this->assertNotNull($warning);
        $this->assertStringContainsString('BS', $warning);
        $this->assertDatabaseHas('mechanics', ['code' => 'BS', 'name' => 'Budi Santoso']);
        $this->assertDatabaseMissing('mechanics', ['code' => 'BS', 'name' => 'Bambang Surya']);
    }

    public function test_impor_tetap_memperbarui_jika_kode_dan_nama_sama(): void
    {
        $this->buatMekanik('BS', 'Budi Santoso');

        $resolver = app(MechanicResolver::class);
        $warning = $resolver->registerFromSheet('BS', 'budi  santoso');

        $this->assertNull($warning);
        $this->assertDatabaseHas('mechanics', ['code' => 'BS', 'name' => 'budi santoso']);
    }
}
