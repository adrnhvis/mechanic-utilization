<?php

namespace App\Providers;

use App\Services\Ai\FakeKMeansRunner;
use App\Services\Ai\KMeansRunner;
use App\Services\Ai\PythonKMeansRunner;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('api-login', fn (Request $request): Limit => Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip()));

        RateLimiter::for('api-employee-login', fn (Request $request): Limit => Limit::perMinute(5)->by(strtolower((string) $request->input('login')).'|'.$request->ip()));
    }
}
