<?php

namespace App\Services\Employees;

use App\Enums\UserRole;
use App\Models\Mechanic;
use App\Models\User;
use InvalidArgumentException;

/**
 * Akun karyawan untuk aplikasi mobile. Akun memakai tabel users dengan role employee
 * dan terhubung ke satu baris mechanics; akun ini tidak bisa masuk panel web.
 */
final class EmployeeAccountService
{
    public function create(Mechanic $mechanic, string $password): User
    {
        if ($mechanic->user()->exists()) {
            throw new InvalidArgumentException('Mekanik ini sudah punya akun.');
        }

        if (! $mechanic->is_registered) {
            throw new InvalidArgumentException('Mekanik nonaktif tidak bisa diberi akun baru.');
        }

        return User::query()->create([
            'name' => $mechanic->name,
            'email' => $this->internalEmail($mechanic),
            'password' => $password,
            'role' => UserRole::Employee,
            'is_active' => true,
            'mechanic_id' => $mechanic->id,
        ]);
    }

    public function resetPassword(User $user, string $password): void
    {
        $user->forceFill(['password' => $password])->save();

        // Token lama dicabut agar sesi di perangkat lain tidak memakai sandi lama.
        $user->tokens()->delete();
    }

    public function setActive(User $user, bool $active): void
    {
        $user->forceFill(['is_active' => $active])->save();

        if (! $active) {
            $user->tokens()->delete();
        }
    }

    public function delete(User $user): void
    {
        $user->tokens()->delete();
        $user->delete();
    }

    /**
     * Email internal hanya untuk memenuhi kolom unik; karyawan login memakai kode mekanik.
     */
    public function internalEmail(Mechanic $mechanic): string
    {
        $lokal = preg_replace('/[^a-z0-9._-]/', '', strtolower($mechanic->code)) ?: 'mekanik'.$mechanic->id;
        $email = $lokal.'@karyawan.local';
        $urut = 1;

        while (User::query()->where('email', $email)->exists()) {
            $email = $lokal.$urut.'@karyawan.local';
            $urut++;
        }

        return $email;
    }
}
