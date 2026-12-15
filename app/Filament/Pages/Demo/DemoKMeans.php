<?php

namespace App\Filament\Pages\Demo;

use App\Support\Demo\DemoFixtures;

class DemoKMeans extends DemoPage
{
    protected static ?string $slug = 'demo/k-means';

    protected static ?string $title = 'Demo K-Means';

    public string $bagian = 'kmeans';

    protected function data(): array
    {
        return DemoFixtures::kmeans();
    }
}
