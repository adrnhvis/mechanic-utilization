<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * FEAT-11 bagian (c): token Sanctum, read-only, tanpa session.
 */
class ApiAuthTest extends TestCase
{
    use RefreshDatabase;

    private function pengguna(): User
    {
        return User::factory()->create([
            'email' => 'operator@example.test',
            'password' => Hash::make('rahasia-panjang'),
        ]);
    }

    public function test_ac_11_1_login_benar_mengembalikan_token(): void
    {
        $this->pengguna();

        $res = $this->postJson('/api/v1/auth/token', [
            'email' => 'operator@example.test',
            'password' => 'rahasia-panjang',
            'device_name' => 'Pixel 7',
        ]);

        $res->assertCreated()
            ->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'name', 'email']]);

        $this->assertSame('Bearer', $res->json('token_type'));
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_ac_11_1b_token_login_punya_masa_berlaku_sesuai_config(): void
    {
        $this->pengguna();

        $res = $this->postJson('/api/v1/auth/token', [
            'email' => 'operator@example.test',
            'password' => 'rahasia-panjang',
            'device_name' => 'Pixel 7',
        ])->assertCreated();

        $kedaluwarsa = CarbonImmutable::parse($res->json('expires_at'));
        $this->assertTrue($kedaluwarsa->between(now()->addDays(6), now()->addDays(8)));
    }

    public function test_ac_11_2_kata_sandi_salah_ditolak_422(): void
    {
        $this->pengguna();

        $this->postJson('/api/v1/auth/token', [
            'email' => 'operator@example.test',
            'password' => 'salah',
            'device_name' => 'Pixel 7',
        ])->assertStatus(422)->assertJsonValidationErrors('email');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_ac_11_3_tanpa_token_endpoint_terlindung_401(): void
    {
        foreach (['/api/v1/me', '/api/v1/dashboard?year=2026', '/api/v1/clustering-runs', '/api/v1/anomalies', '/api/v1/settings'] as $url) {
            $this->getJson($url)->assertUnauthorized();
        }
    }

    public function test_ac_11_4_logout_mencabut_token_yang_dipakai(): void
    {
        $user = $this->pengguna();
        $token = $user->createToken('Pixel 7')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_ac_11_4b_token_yang_dicabut_membalas_401_json_bukan_redirect(): void
    {
        $user = $this->pengguna();
        $token = $user->createToken('Pixel 7')->plainTextToken;
        $user->tokens()->delete();

        // Tanpa header Accept, seperti klien OkHttp di Android: harus tetap 401, bukan redirect.
        $this->withToken($token)
            ->get('/api/v1/me')
            ->assertUnauthorized()
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_ac_11_5_me_mengembalikan_pengguna_token(): void
    {
        $user = $this->pengguna();

        $this->withToken($user->createToken('Pixel 7')->plainTextToken)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'operator@example.test');
    }

    public function test_ac_11_6_login_dibatasi_lima_per_menit(): void
    {
        $this->pengguna();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/token', [
                'email' => 'operator@example.test',
                'password' => 'salah',
                'device_name' => 'Pixel 7',
            ])->assertStatus(422);
        }

        $this->postJson('/api/v1/auth/token', [
            'email' => 'operator@example.test',
            'password' => 'rahasia-panjang',
            'device_name' => 'Pixel 7',
        ])->assertStatus(429);
    }

    public function test_ac_11_7_tidak_ada_endpoint_tulis_selain_auth(): void
    {
        $user = $this->pengguna();
        $token = $user->createToken('Pixel 7')->plainTextToken;

        foreach (['/api/v1/dashboard', '/api/v1/clustering-runs', '/api/v1/anomalies', '/api/v1/settings'] as $url) {
            $this->withToken($token)->postJson($url)->assertStatus(405);
            $this->withToken($token)->deleteJson($url)->assertStatus(405);
        }
    }
}
