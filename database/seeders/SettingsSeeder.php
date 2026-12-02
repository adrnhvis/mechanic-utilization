<?php

namespace Database\Seeders;

use App\Services\Settings\SettingsRepository;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        // Idempoten: firstOrCreate di SettingsRepository::current()
        app(SettingsRepository::class)->current();
    }
}
