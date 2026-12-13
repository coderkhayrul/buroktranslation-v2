<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Admin;
use App\Services\Invoices\InvoiceService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Issues business accounts' monthly invoices for one month (runs on the queue). */
class GenerateMonthlyInvoices implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @param string $month "YYYY-MM" */
    public function __construct(public readonly string $month, public readonly ?int $adminId = null) {}

    public function uniqueId(): string
    {
        return $this->month;
    }

    public function handle(InvoiceService $invoices): void
    {
        $invoices->generateMonthly(CarbonImmutable::createFromFormat('!Y-m', $this->month), $this->adminId ? Admin::query()->find($this->adminId) : null);
    }
}
