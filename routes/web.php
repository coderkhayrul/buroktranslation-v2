<?php

declare(strict_types=1);

use App\Http\Controllers\Account\DashboardController as AccountDashboardController;
use App\Http\Controllers\Auth\ConfirmPasswordController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\DocumentAnalyzerController;
use App\Http\Controllers\Frontend\OrderController;
use App\Http\Controllers\Frontend\QuoteViewController;
use App\Http\Controllers\Frontend\TrackController;
use App\Http\Controllers\Frontend\TranslatorController;
use App\Http\Controllers\PaymentReturnController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\QuoteController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

// Become a translator: the page and its application form (multipart AJAX; send the X-CSRF-TOKEN header).
Route::get('/translator', [TranslatorController::class, 'show'])->name('translator');
Route::post('/translator/apply', [TranslatorController::class, 'apply'])->middleware('throttle:linguist-applications')->name('translator.apply');

// Order form, private quote links and the tracking page.
Route::get('/order', [OrderController::class, 'show'])->name('order');
Route::post('/order', [OrderController::class, 'store'])->middleware('throttle:orders')->name('order.store');
Route::get('/quotes/{token}', [QuoteViewController::class, 'show'])->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:60,1')->name('quotes.view');
Route::post('/quotes/{token}', [QuoteViewController::class, 'accept'])->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:orders')->name('quotes.accept');
Route::get('/track', [TrackController::class, 'show'])->name('track');
Route::post('/track', [TrackController::class, 'lookup'])->middleware('throttle:order-tracking')->name('track.lookup');
Route::middleware('throttle:order-tracking-actions')->group(function (): void {
    Route::post('/track/{order}/files', [TrackController::class, 'addFiles'])->name('track.files');
    Route::post('/track/{order}/notifications', [TrackController::class, 'notifications'])->name('track.notifications');
    Route::post('/track/{order}/pay', [TrackController::class, 'pay'])->name('track.pay');
    Route::get('/track/{order}/files/{file}', [TrackController::class, 'download'])->name('track.download');
});

// Live price check for the quote calculator and order form (JSON; send the X-CSRF-TOKEN header).
Route::post('/quote', QuoteController::class)->middleware('throttle:quote')->name('quote.calculate');

// Page / word / character estimates for an uploaded file (JSON; send the X-CSRF-TOKEN header).
Route::post('/documents/analyze', DocumentAnalyzerController::class)->middleware('throttle:document-analysis')->name('documents.analyze');

// Payments: customers come back here from Stripe / PayPal; gateways post webhooks (signature-checked, no CSRF).
Route::get('/payments/{payment}/return', [PaymentReturnController::class, 'return'])->middleware('throttle:60,1')->name('payments.return');
Route::get('/payments/{payment}/cancel', [PaymentReturnController::class, 'cancel'])->middleware('throttle:60,1')->name('payments.cancel');
Route::post('/webhooks/payments/{gateway}', PaymentWebhookController::class)
    ->whereIn('gateway', ['stripe', 'paypal'])
    ->middleware('throttle:payment-webhooks')
    ->name('webhooks.payments');

/*
|--------------------------------------------------------------------------
| Customer authentication (guard: web)
|--------------------------------------------------------------------------
*/
Route::middleware('guest:web')->group(function (): void {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:login');

    Route::get('register', [RegisterController::class, 'create'])->name('register');
    Route::post('register', [RegisterController::class, 'store'])->middleware('throttle:register');

    Route::get('forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [ForgotPasswordController::class, 'store'])->middleware('throttle:password-reset')->name('password.email');

    Route::get('reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [ResetPasswordController::class, 'store'])->middleware('throttle:password-reset')->name('password.store');
});

Route::middleware('auth:web')->group(function (): void {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:auth-actions'])->name('verification.verify');
    Route::post('email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:auth-actions')->name('verification.send');

    Route::get('confirm-password', [ConfirmPasswordController::class, 'show'])->name('password.confirm');
    Route::post('confirm-password', [ConfirmPasswordController::class, 'store'])->middleware('throttle:auth-actions');
});

/*
|--------------------------------------------------------------------------
| Customer portal
|--------------------------------------------------------------------------
*/
Route::prefix('account')->name('account.')->middleware(['auth:web', 'verified'])->group(function (): void {
    Route::get('/', AccountDashboardController::class)->name('dashboard');
});
