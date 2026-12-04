<?php

namespace App\Providers;

use App\Services\Ai\FakeKMeansRunner;
use App\Services\Ai\KMeansRunner;
use App\Services\Ai\PythonKMeansRunner;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(KMeansRunner::class, function (): KMeansRunner {
            return config('ai.runner') === 'fake'
                ? new FakeKMeansRunner
                : new PythonKMeansRunner;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
