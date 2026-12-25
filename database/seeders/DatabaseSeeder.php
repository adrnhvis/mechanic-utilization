<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SettingsSeeder::class,
            SohUserSeeder::class,
        ]);

        // Data karyawan dan data kerja contoh hanya untuk pengembangan/demo, bukan data produksi.
        if (app()->environment(['local', 'testing'])) {
            $this->call([
                DemoKaryawanSeeder::class,
                DemoWorkSeeder::class,
            ]);
        }
    }
}
