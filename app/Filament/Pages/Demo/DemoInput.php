<?php

namespace App\Filament\Pages\Demo;

use App\Support\Demo\DemoFixtures;

class DemoInput extends DemoPage
{
    protected static ?string $slug = 'demo/input-kerja';

    protected static ?string $title = 'Demo Input Kerja';

    public string $bagian = 'input';

    protected function data(): array
    {
        return DemoFixtures::input();
    }
}
