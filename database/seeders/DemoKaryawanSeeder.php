<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Mechanic;
use App\Models\User;
use App\Services\Employees\EmployeeAccountService;
use Illuminate\Database\Seeder;

/**
 * Data karyawan contoh untuk pengembangan dan demo. Hanya dijalankan di local/testing
 * (lihat DatabaseSeeder). Sandi akun demo: karyawan123.
 */
class DemoKaryawanSeeder extends Seeder
{
    public const PASSWORD = 'karyawan123';

    public function run(): void
    {
        $daftar = [
            ['MP', 'Muhammad Prasetyo'],
            ['AR', 'Arif Rahman'],
            ['BS', 'Budi Santoso'],
            ['DN', 'Dian Nugroho'],
            ['EW', 'Eko Wibowo'],
            ['FR', 'Fajar Ramadhan'],
        ];

        $akun = app(EmployeeAccountService::class);

        foreach ($daftar as [$kode, $nama]) {
            $mekanik = Mechanic::query()->updateOrCreate(
                ['code' => $kode],
                [
                    'name' => $nama,
                    'name_normalized' => strtolower($nama),
                    'is_registered' => true,
                ],
            );

            if ($mekanik->user()->exists()) {
                continue;
            }

            User::query()->create([
                'name' => $nama,
                'email' => $akun->internalEmail($mekanik),
                'password' => self::PASSWORD,
                'role' => UserRole::Employee,
                'is_active' => true,
                'mechanic_id' => $mekanik->id,
            ]);
        }

        $this->command?->info('Data karyawan demo siap. Login mobile memakai kode mekanik dengan sandi '.self::PASSWORD.'.');
    }
}
