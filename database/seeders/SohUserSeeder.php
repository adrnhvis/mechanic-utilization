<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SohUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('SOH_EMAIL');
        $password = env('SOH_PASSWORD');

        if (! $email || ! $password) {
            $this->command?->warn('SOH_EMAIL/SOH_PASSWORD belum diisi di .env; akun SOH tidak dibuat.');

            return;
        }

        User::query()->updateOrCreate(
            ['email' => $email],
            ['name' => env('SOH_NAME', 'Service Operation Head'), 'password' => Hash::make($password), 'role' => UserRole::Manager, 'is_active' => true],
        );
    }
}
