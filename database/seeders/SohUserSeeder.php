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
        $name = env('SOH_NAME') ?: 'Service Operation Head';
        $email = env('SOH_EMAIL') ?: 'soh@itu.local';
        $password = env('SOH_PASSWORD') ?: 'rahasia123';

        User::query()->updateOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => Hash::make($password), 'role' => UserRole::Manager, 'is_active' => true],
        );
    }
}
