<?php

namespace App\Filament\Pages\Demo;

use App\Support\Demo\DemoFixtures;

class DemoAnomaly extends DemoPage
{
    protected static ?string $slug = 'demo/anomali';

    protected static ?string $title = 'Demo Anomali';

    public string $bagian = 'anomali';

    protected function data(): array
    {
        return DemoFixtures::anomali();
    }
}
