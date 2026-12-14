<?php

declare(strict_types=1);

use App\Http\Controllers\Linguist\Auth\ForgotPasswordController;
use App\Http\Controllers\Linguist\Auth\LoginController;
use App\Http\Controllers\Linguist\Auth\ResetPasswordController;
use App\Http\Controllers\Linguist\AssignmentController;
use App\Http\Controllers\Linguist\DashboardController;
use App\Http\Controllers\Linguist\PayoutController;
use App\Http\Controllers\Linguist\ProfileController;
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
            Route::redirect('/', '/linguist/dashboard');
            Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

            // Own assignments only: every action checks AssignmentPolicy / OrderFilePolicy.
            Route::get('assignments', [AssignmentController::class, 'index'])->name('assignments.index');
            Route::get('assignments/{assignment}', [AssignmentController::class, 'show'])->whereNumber('assignment')->name('assignments.show');
            Route::post('assignments/{assignment}/accept', [AssignmentController::class, 'accept'])->name('assignments.accept');
            Route::post('assignments/{assignment}/decline', [AssignmentController::class, 'decline'])->name('assignments.decline');
            Route::post('assignments/{assignment}/start', [AssignmentController::class, 'start'])->name('assignments.start');
            Route::post('assignments/{assignment}/files', [AssignmentController::class, 'upload'])->middleware('throttle:30,1')->name('assignments.upload');
            Route::delete('assignments/{assignment}/files/{file}', [AssignmentController::class, 'removeUpload'])->name('assignments.files.destroy');
            Route::post('assignments/{assignment}/deliver', [AssignmentController::class, 'deliver'])->name('assignments.deliver');
            Route::get('files/{file}', [AssignmentController::class, 'download'])->middleware('throttle:120,1')->name('files.download');

            Route::get('payouts', [PayoutController::class, 'index'])->name('payouts.index');
            Route::put('payouts/method', [PayoutController::class, 'updateMethod'])->middleware('throttle:10,1')->name('payouts.method');

            Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
            Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
            Route::post('availability', [ProfileController::class, 'availability'])->name('availability');
        });
    });
});
