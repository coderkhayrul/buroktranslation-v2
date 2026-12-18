<?php

declare(strict_types=1);

use App\Http\Controllers\Account;
use App\Http\Controllers\Account\DashboardController as AccountDashboardController;
use App\Http\Controllers\Auth\ConfirmPasswordController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\DocumentAnalyzerController;
use App\Http\Controllers\Frontend\BlogController;
use App\Http\Controllers\Frontend\ContactController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\NewsletterController;
use App\Http\Controllers\Frontend\OrderController;
use App\Http\Controllers\Frontend\PageController;
use App\Http\Controllers\Frontend\QuoteViewController;
use App\Http\Controllers\Frontend\ReviewController;
use App\Http\Controllers\Frontend\SeoController;
use App\Http\Controllers\Frontend\SolutionsController;
use App\Http\Controllers\Frontend\TrackController;
use App\Http\Controllers\Frontend\TranslatorController;
use App\Http\Controllers\PaymentReturnController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\QuoteController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Inner pages
Route::controller(PageController::class)->group(function (): void {
    Route::get('/certified', 'certified')->name('pages.certified');
    Route::get('/standard', 'standard')->name('pages.standard');
    Route::get('/pricing', 'pricing')->name('pages.pricing');
    Route::get('/about', 'about')->name('pages.about');
    Route::get('/faq', 'faq')->name('pages.faq');
    Route::get('/contact', 'contact')->name('pages.contact');
    Route::get('/privacy-policy', 'privacy')->name('pages.privacy');
    Route::get('/refund-policy', 'refund')->name('pages.refund');
    Route::get('/terms', 'terms')->name('pages.terms');
    Route::get('/sitemap', 'sitemap')->name('pages.sitemap');
});
Route::controller(SolutionsController::class)->group(function (): void {
    Route::get('/languages', 'languages')->name('pages.languages');
    Route::get('/documents', 'documents')->name('pages.documents');
    Route::get('/use-cases', 'useCases')->name('pages.use-cases');
    Route::get('/use-cases/{slug}', 'useCase')->where('slug', '[a-z0-9-]+')->name('pages.use-case');
    Route::get('/industries', 'industries')->name('pages.industries');
    Route::get('/industries/{slug}', 'industry')->where('slug', '[a-z0-9-]+')->name('pages.industry');
});
Route::get('/reviews', ReviewController::class)->name('pages.reviews');
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('blog.show');

// Footer newsletter (JSON for AJAX; send the X-CSRF-TOKEN header).
Route::post('/newsletter', [NewsletterController::class, 'store'])->middleware('throttle:newsletter')->name('newsletter.store');

// SEO: generated sitemap and admin-controlled robots.txt (Content -> SEO).
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

// Contact form (JSON for AJAX; send the X-CSRF-TOKEN header).
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:contact')->name('contact.store');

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
Route::prefix('account')->name('account.')->middleware(['auth:web', 'customer.active', 'verified'])->group(function (): void {
    Route::redirect('/', '/account/dashboard');
    Route::get('dashboard', AccountDashboardController::class)->name('dashboard');

    // My orders (route key: order number; the controller allows the owner, or the company's team owners and admins)
    Route::get('orders', [Account\OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [Account\OrderController::class, 'show'])->name('orders.show');
    Route::get('orders/{order}/files/{file}', [Account\OrderController::class, 'download'])->whereUuid('file')->name('orders.files.download');
    Route::post('orders/{order}/revision', [Account\OrderController::class, 'revision'])->middleware('throttle:6,1')->name('orders.revision');
    Route::post('orders/{order}/review', [Account\OrderController::class, 'review'])->middleware('throttle:6,1')->name('orders.review');
    Route::delete('orders/{order}/files', [Account\OrderController::class, 'deleteFiles'])->name('orders.files.destroy');
    Route::post('orders/{order}/pay', [Account\OrderController::class, 'pay'])->middleware('throttle:10,1')->name('orders.pay');

    // Payments and invoices
    Route::get('billing', [Account\BillingController::class, 'index'])->name('billing');
    Route::get('invoices/{invoice}/pdf', [Account\BillingController::class, 'pdf'])->name('invoices.pdf');
    Route::post('invoices/{invoice}/pay', [Account\BillingController::class, 'payInvoice'])->middleware('throttle:10,1')->name('invoices.pay');
    Route::get('quotes/{quote}', [Account\QuoteController::class, 'show'])->name('quotes.show');
    Route::post('quotes/{quote}/accept', [Account\QuoteController::class, 'accept'])->middleware('throttle:10,1')->name('quotes.accept');

    // Profile and security
    Route::get('profile', [Account\ProfileController::class, 'show'])->name('profile');
    Route::put('profile', [Account\ProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/shipping', [Account\ProfileController::class, 'shipping'])->name('profile.shipping');
    Route::put('profile/password', [Account\ProfileController::class, 'password'])->middleware('throttle:6,1')->name('profile.password');
    // Business team (switched off: config/features.php business_accounts).
    Route::middleware('feature:business_accounts')->group(function (): void {
        Route::put('team/company', [Account\TeamController::class, 'company'])->name('team.company');
        Route::post('team/invitations', [Account\TeamController::class, 'invite'])->middleware('throttle:10,1')->name('team.invite');
        Route::delete('team/invitations/{invitation}', [Account\TeamController::class, 'cancelInvitation'])->whereNumber('invitation')->name('team.invitations.destroy');
        Route::patch('team/members/{member}', [Account\TeamController::class, 'role'])->whereNumber('member')->name('team.role');
        Route::delete('team/members/{member}', [Account\TeamController::class, 'remove'])->whereNumber('member')->name('team.remove');
        Route::post('team/leave', [Account\TeamController::class, 'leave'])->name('team.leave');
        Route::get('team/join/{token}', [Account\TeamController::class, 'join'])->where('token', '[A-Za-z0-9]{40,80}')->name('team.join');
        Route::post('team/join/{token}', [Account\TeamController::class, 'accept'])->where('token', '[A-Za-z0-9]{40,80}')->name('team.join.accept');
    });
});
