<?php

namespace Tests\Feature\Employees;

use App\Enums\UserRole;
use App\Filament\Resources\Mechanics\Pages\ListMechanics;
use App\Models\Mechanic;
use App\Models\User;
use App\Services\Employees\EmployeeAccountService;
use Database\Seeders\DemoKaryawanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class EmployeeAccountTest extends TestCase
{
    use RefreshDatabase;

    private function mekanik(string $kode = 'MP'): Mechanic
    {
        return Mechanic::query()->create([
            'code' => $kode,
            'name' => 'Mekanik '.$kode,
            'name_normalized' => strtolower('Mekanik '.$kode),
            'is_registered' => true,
        ]);
    }

    public function test_manajer_bisa_masuk_panel_dan_karyawan_tidak(): void
    {
        $manajer = User::factory()->create();
        $karyawan = User::factory()->create([
            'role' => UserRole::Employee,
            'mechanic_id' => $this->mekanik()->id,
        ]);

        $this->actingAs($manajer)->get('/admin')->assertOk();
        $this->actingAs($karyawan)->get('/admin')->assertForbidden();
    }

    public function test_akun_karyawan_nonaktif_tidak_bisa_masuk_panel(): void
    {
        $manajer = User::factory()->create(['is_active' => false]);

        $this->actingAs($manajer)->get('/admin')->assertForbidden();
    }

    public function test_buat_akun_menautkan_mekanik_dan_memakai_role_karyawan(): void
    {
        $mekanik = $this->mekanik();
        $user = app(EmployeeAccountService::class)->create($mekanik, 'rahasia123');

        $this->assertSame(UserRole::Employee, $user->role);
        $this->assertSame($mekanik->id, $user->mechanic_id);
        $this->assertSame('mp@karyawan.local', $user->email);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertTrue($user->is_active);
    }

    public function test_satu_mekanik_hanya_boleh_punya_satu_akun(): void
    {
        $mekanik = $this->mekanik();
        $service = app(EmployeeAccountService::class);
        $service->create($mekanik, 'rahasia123');

        $this->expectException(InvalidArgumentException::class);

        $service->create($mekanik->refresh(), 'rahasia456');
    }

    public function test_reset_sandi_dan_nonaktifkan_akun_mencabut_token_lama(): void
    {
        $mekanik = $this->mekanik();
        $service = app(EmployeeAccountService::class);
        $user = $service->create($mekanik, 'rahasia123');

        $user->createToken('hp-1');
        $service->resetPassword($user, 'rahasia456');
        $this->assertSame(0, $user->tokens()->count());
        $this->assertTrue(Hash::check('rahasia456', $user->refresh()->password));

        $user->createToken('hp-2');
        $service->setActive($user, false);
        $this->assertSame(0, $user->tokens()->count());
        $this->assertFalse($user->refresh()->is_active);
    }

    public function test_halaman_karyawan_tampil_dengan_ringkasan(): void
    {
        $this->actingAs(User::factory()->create());
        $mekanik = $this->mekanik();

        Livewire::test(ListMechanics::class)
            ->assertOk()
            ->assertSee('Total Karyawan')
            ->assertSee($mekanik->code);
    }

    public function test_seeder_demo_membuat_enam_karyawan_dan_idempoten(): void
    {
        $this->seed(DemoKaryawanSeeder::class);
        $this->seed(DemoKaryawanSeeder::class);

        $this->assertSame(6, Mechanic::query()->count());
        $this->assertSame(6, User::query()->where('role', UserRole::Employee->value)->count());
        $this->assertSame(0, User::query()->whereNull('mechanic_id')->where('role', UserRole::Employee->value)->count());
    }
}
