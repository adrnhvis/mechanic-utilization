<?php

use App\Http\Controllers\Api\V1\AnomalyController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ClusteringRunController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\SettingController;
use App\Http\Controllers\Api\V2\AuthController as EmployeeAuthController;
use App\Http\Controllers\Api\V2\MeController;
use App\Http\Controllers\Api\V2\WorkController;
use Illuminate\Support\Facades\Route;

/*
 * FEAT-11 Mobile API, read-only. Aksi tulis (impor, K-Means, edit VST, settings) tetap di web.
 * v1 = aplikasi manajer. Kontraknya tidak boleh berubah.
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

/*
 * v2 = aplikasi karyawan. Login memakai kode mekanik; semua data dikunci ke mekanik pemilik token.
 */
Route::prefix('v2')->name('api.v2.')->group(function (): void {
    Route::post('auth/token', [EmployeeAuthController::class, 'token'])
        ->middleware('throttle:api-employee-login')
        ->name('auth.token');

    Route::middleware(['auth:sanctum', 'employee', 'throttle:api'])->group(function (): void {
        Route::post('auth/logout', [EmployeeAuthController::class, 'logout'])->name('auth.logout');
        Route::get('me', MeController::class)->name('me');
        Route::get('work', [WorkController::class, 'index'])->name('work.index');
        Route::get('work/{work}', [WorkController::class, 'show'])->name('work.show');
    });
});
