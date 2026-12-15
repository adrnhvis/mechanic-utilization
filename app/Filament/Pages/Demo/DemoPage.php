<?php

namespace App\Filament\Pages\Demo;

use Filament\Pages\Page;

/**
 * Dasar halaman demo. Data berasal dari DemoFixtures (tetap, tanpa akses tabel operasional).
 * Halaman demo tidak muncul sendiri di navigasi; hanya index demo yang terdaftar.
 */
abstract class DemoPage extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.demo.show';

    public string $bagian = 'dashboard';

    /** @return array<string, mixed> */
    abstract protected function data(): array;

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return ['demo' => $this->data()];
    }
}
