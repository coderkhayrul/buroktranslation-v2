<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Business accounts: last month's invoice, issued on the 1st (Phase 6).
Schedule::job(fn () => new App\Jobs\GenerateMonthlyInvoices(now()->subMonthNoOverflow()->format('Y-m')))
    ->monthlyOn(1, '02:00')
    ->when(fn (): bool => (bool) config('features.business_accounts'))
    ->name('invoices:monthly')
    ->onOneServer();
