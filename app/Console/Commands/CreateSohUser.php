<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

#[Signature('soh:create-user {email} {name}')]
#[Description('Membuat akun SOH (tanpa registrasi publik)')]
class CreateSohUser extends Command
{
    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $name = (string) $this->argument('name');

        if (User::query()->where('email', $email)->exists()) {
            $this->error("Email {$email} sudah terdaftar.");

            return self::FAILURE;
        }

        $password = (string) $this->secret('Kata sandi (minimal 8 karakter)');
        $confirm = (string) $this->secret('Ulangi kata sandi');

        $validator = Validator::make(
            ['email' => $email, 'name' => $name, 'password' => $password],
            ['email' => ['required', 'email'], 'name' => ['required', 'string', 'max:255'], 'password' => ['required', 'string', 'min:8']],
        );

        if ($validator->fails() || $password !== $confirm) {
            $this->error($password !== $confirm ? 'Kata sandi tidak sama.' : $validator->errors()->first());

            return self::FAILURE;
        }

        User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => UserRole::Manager,
            'is_active' => true,
        ]);

        $this->info("Akun SOH {$email} berhasil dibuat.");

        return self::SUCCESS;
    }
}
