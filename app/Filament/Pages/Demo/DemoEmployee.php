<?php

namespace App\Filament\Pages\Demo;

use App\Support\Demo\DemoFixtures;

class DemoEmployee extends DemoPage
{
    protected static ?string $slug = 'demo/karyawan';

    protected static ?string $title = 'Demo Karyawan & Akun';

    public string $bagian = 'karyawan';

    protected function data(): array
    {
        return DemoFixtures::employee();
    }
}
