<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionTimeoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_session_lifetime_adalah_120_menit(): void
    {
        $this->assertSame(120, (int) config('session.lifetime'));
    }

    public function test_idle_121_menit_mengharuskan_login_ulang(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/admin')->assertOk();

        $this->travel(121)->minutes();

        $this->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_aktivitas_dalam_120_menit_tetap_login(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/admin')->assertOk();

        $this->travel(60)->minutes();
        $this->get('/admin')->assertOk();

        $this->travel(60)->minutes();
        $this->get('/admin')->assertOk();
    }
}
