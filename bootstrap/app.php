<?php

use App\Http\Middleware\EnsureEmployeeAccount;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Token yang dicabut atau kedaluwarsa harus membalas 401 JSON, bukan redirect ke route "login"
        // (yang tidak ada di aplikasi API) yang berakhir 500.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') || $request->expectsJson()
            ? null
            : route('filament.admin.auth.login'));

        // API v2 karyawan: tolak akun non-employee/nonaktif.
        $middleware->alias([
            'employee' => EnsureEmployeeAccount::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
