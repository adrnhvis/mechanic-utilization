<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Filament\Auth\Pages\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private function buatSoh(): User
    {
        return User::query()->create([
            'name' => 'SOH',
            'email' => 'soh@itu.local',
            'password' => Hash::make('rahasia123'),
        ]);
    }

    public function test_login_dengan_kredensial_benar_redirect_ke_admin(): void
    {
        $this->buatSoh();

        Livewire::test(Login::class)
            ->fillForm(['email' => 'soh@itu.local', 'password' => 'rahasia123'])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect('/admin');

        $this->assertAuthenticated();
    }

    public function test_login_dengan_kata_sandi_salah_ditolak(): void
    {
        $this->buatSoh();

        Livewire::test(Login::class)
            ->fillForm(['email' => 'soh@itu.local', 'password' => 'salah-sekali'])
            ->call('authenticate')
            ->assertHasFormErrors();

        $this->assertGuest();
    }

    public function test_percobaan_gagal_keenam_dalam_semenit_di_throttle(): void
    {
        $this->buatSoh();

        $komponen = Livewire::test(Login::class);

        for ($i = 0; $i < 5; $i++) {
            $komponen->fillForm(['email' => 'soh@itu.local', 'password' => 'salah'])
                ->call('authenticate');
        }

        $komponen->fillForm(['email' => 'soh@itu.local', 'password' => 'salah'])
            ->call('authenticate')
            ->assertNotified();

        $this->assertGuest();
    }

    public function test_root_redirect_ke_admin(): void
    {
        $this->get('/')->assertRedirect('/admin');
    }

    public function test_route_registrasi_tidak_tersedia(): void
    {
        $this->get('/register')->assertNotFound();
        $this->get('/admin/register')->assertNotFound();
    }

    public function test_akses_panel_tanpa_login_diarahkan_ke_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_remember_me_membuat_cookie_remember(): void
    {
        $this->buatSoh();

        $response = Livewire::test(Login::class)
            ->fillForm(['email' => 'soh@itu.local', 'password' => 'rahasia123', 'remember' => true])
            ->call('authenticate');

        $response->assertHasNoFormErrors();

        $this->assertAuthenticated();
        $user = $this->app['auth']->guard('web')->user();
        $this->assertNotNull($user?->getRememberToken(), 'Remember token harus terisi saat remember me dicentang.');
    }
}
