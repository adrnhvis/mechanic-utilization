<?php

use App\Http\Controllers\Api\V1\AnomalyController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ClusteringRunController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\SettingController;
use Illuminate\Support\Facades\Route;

/*
 * FEAT-11 Mobile API, read-only. Aksi tulis (impor, K-Means, edit VST, settings) tetap di web.
 */
Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::post('auth/token', [AuthController::class, 'token'])
        ->middleware('throttle:api-login')
        ->name('auth.token');

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('me', [AuthController::class, 'me'])->name('me');
        Route::get('dashboard', DashboardController::class)->name('dashboard');
        Route::get('clustering-runs', [ClusteringRunController::class, 'index'])->name('runs.index');
        Route::get('clustering-runs/{run}', [ClusteringRunController::class, 'show'])->name('runs.show');
        Route::get('clustering-runs/{run}/results', [ClusteringRunController::class, 'results'])->name('runs.results');
        Route::get('anomalies', AnomalyController::class)->name('anomalies');
        Route::get('settings', SettingController::class)->name('settings');
    });
});
