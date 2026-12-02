<?php

namespace Tests\Feature\Console;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateSohUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_duplikat_ditolak_dan_jumlah_user_tetap(): void
    {
        User::query()->create([
            'name' => 'SOH',
            'email' => 'soh@itu.local',
            'password' => 'x',
        ]);

        $this->artisan('soh:create-user', ['email' => 'soh@itu.local', 'name' => 'Duplikat'])
            ->expectsOutputToContain('sudah terdaftar')
            ->assertExitCode(1);

        $this->assertSame(1, User::query()->count());
    }

    public function test_akun_baru_dibuat_dengan_kata_sandi_terkonfirmasi(): void
    {
        $this->artisan('soh:create-user', ['email' => 'wakil@itu.local', 'name' => 'Wakil SOH'])
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi kata sandi', 'rahasia123')
            ->expectsOutputToContain('berhasil dibuat')
            ->assertExitCode(0);

        $this->assertDatabaseHas('users', ['email' => 'wakil@itu.local']);
    }

    public function test_kata_sandi_kurang_dari_delapan_karakter_ditolak(): void
    {
        $this->artisan('soh:create-user', ['email' => 'pendek@itu.local', 'name' => 'Pendek'])
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'abc')
            ->expectsQuestion('Ulangi kata sandi', 'abc')
            ->assertExitCode(1);

        $this->assertDatabaseMissing('users', ['email' => 'pendek@itu.local']);
    }
}
