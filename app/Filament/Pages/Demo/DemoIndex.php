<?php

namespace App\Filament\Pages\Demo;

use App\Support\Demo\DemoFixtures;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class DemoIndex extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static string|UnitEnum|null $navigationGroup = 'Demo';

    protected static ?string $navigationLabel = 'Demo Fitur';

    protected static ?string $title = 'Demo Fitur';

    protected static ?string $slug = 'demo';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.demo.index';

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return ['menu' => DemoFixtures::menu()];
    }
}
