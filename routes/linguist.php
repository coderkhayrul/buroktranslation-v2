<?php

declare(strict_types=1);

use App\Http\Controllers\Linguist\Auth\ForgotPasswordController;
use App\Http\Controllers\Linguist\Auth\LoginController;
use App\Http\Controllers\Linguist\Auth\ResetPasswordController;
use App\Http\Controllers\Linguist\DashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Linguist portal (guard: linguist) — loaded with the "web" middleware group
|--------------------------------------------------------------------------
*/
Route::prefix('linguist')->name('linguist.')->group(function (): void {

    Route::middleware('guest:linguist')->group(function (): void {
        Route::get('login', [LoginController::class, 'create'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');

        Route::get('forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
        Route::post('forgot-password', [ForgotPasswordController::class, 'store'])->middleware('throttle:password-reset')->name('password.email');

        Route::get('reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
        Route::post('reset-password', [ResetPasswordController::class, 'store'])->middleware('throttle:password-reset')->name('password.store');
    });

    Route::middleware('auth:linguist')->group(function (): void {
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
        Route::get('application-status', [DashboardController::class, 'pending'])->name('pending');

        Route::middleware('linguist.approved')->group(function (): void {
            Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        });
    });
});
