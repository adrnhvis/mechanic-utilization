<?php

namespace App\Filament\Pages\Demo;

use App\Support\Demo\DemoFixtures;

class DemoDashboard extends DemoPage
{
    protected static ?string $slug = 'demo/dashboard';

    protected static ?string $title = 'Demo Dashboard';

    public string $bagian = 'dashboard';

    protected function data(): array
    {
        return DemoFixtures::dashboard();
    }
}
