<?php

declare(strict_types=1);

namespace App\Services\Account;

use App\Enums\InvoiceStatus;
use App\Enums\OrderFileKind;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderFile;
use App\Models\OrderNote;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use App\Services\ActivityLog\ActivityLogService;
use App\Services\Admin\StorageUsageService;
use App\Services\Invoices\InvoiceService;
use App\Services\Orders\OrderNotifier;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * The customer portal's orders: lists, the overview, downloads, revision requests and "Delete my files".
 * Every query is limited to Order::visibleTo($user): their own orders, plus the company's for team owners and admins.
 */
class AccountOrderService
{
    public const TABS = ['active' => 'In progress', 'payment' => 'Awaiting payment', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'all' => 'All'];

    private const DISK = 'local';

    public function __construct(
        private readonly ActivityLogService $activity,
        private readonly OrderNotifier $notifier,
        private readonly InvoiceService $invoices,
        private readonly StorageUsageService $storageUsage,
    ) {}

    public function paginate(User $user, string $tab, int $perPage = 10): LengthAwarePaginator
    {
        $query = Order::query()->visibleTo($user)->with(['source:id,name_en', 'target:id,name_en', 'user:id,first_name,last_name']);
        $this->applyTab($query, $tab);

        return $query->latest()->latest('id')->paginate($perPage)->withQueryString();
    }

    /** @return array<string, int> */
    public function counts(User $user): array
    {
        $open = OrderStatus::openValues();
        $row = Order::query()->visibleTo($user)->toBase()->selectRaw(
            'count(*) as total,
             sum(case when status in ('.$this->marks($open).') then 1 else 0 end) as active,
             sum(case when status = ? then 1 else 0 end) as payment,
             sum(case when status = ? then 1 else 0 end) as completed,
             sum(case when status = ? then 1 else 0 end) as cancelled',
            [...$open, OrderStatus::PendingPayment->value, OrderStatus::Delivered->value, OrderStatus::Cancelled->value],
        )->first();

        return ['all' => (int) $row->total, 'active' => (int) $row->active, 'payment' => (int) $row->payment, 'completed' => (int) $row->completed, 'cancelled' => (int) $row->cancelled];
    }

    /** @return array{counts: array<string, int>, awaiting_cents: int, invoices_due_cents: int, active: Collection<int, Order>, activity: Collection<int, array{icon: string, text: string, at: Carbon, url: ?string}>} */
    public function overview(User $user): array
    {
        $awaiting = Order::query()->visibleTo($user)->where('status', OrderStatus::PendingPayment->value)->sum('total_cents');
        $openInvoices = Invoice::query()->visibleTo($user)->where('status', InvoiceStatus::Open->value)->get();

        return [
            'counts' => $this->counts($user),
            'awaiting_cents' => (int) $awaiting,
            'invoices_due_cents' => (int) $openInvoices->sum(fn (Invoice $invoice): int => $this->invoices->outstandingCents($invoice)),
            'active' => Order::query()->visibleTo($user)
                ->whereIn('status', [...OrderStatus::openValues(), OrderStatus::PendingPayment->value])
                ->with(['source:id,name_en', 'target:id,name_en'])
                ->orderByRaw('due_at is null, due_at')
                ->latest('id')
                ->limit(4)
                ->get(),
            'activity' => $this->activity($user),
        ];
    }

    /**
     * What happened lately, from the orders' own milestones and the money (never the team's internal notes).
     *
     * @return Collection<int, array{icon: string, text: string, at: Carbon, url: ?string}>
     */
    public function activity(User $user, int $limit = 8): Collection
    {
        $orders = Order::query()->visibleTo($user)->latest('updated_at')->limit(30)
            ->get(['id', 'number', 'status', 'created_at', 'placed_at', 'translating_at', 'delivered_at', 'cancelled_at']);
        $ids = $orders->modelKeys();
        $events = collect();

        foreach ($orders as $order) {
            $url = route('account.orders.show', $order);
            $events->push(['icon' => 'fa-cart-shopping', 'text' => "You placed order {$order->number}", 'at' => $order->created_at, 'url' => $url]);
            $order->translating_at && $events->push(['icon' => 'fa-language', 'text' => "Translation started on {$order->number}", 'at' => $order->translating_at, 'url' => $url]);
            $order->delivered_at && $order->status === OrderStatus::Delivered && $events->push(['icon' => 'fa-file-circle-check', 'text' => "{$order->number} was delivered", 'at' => $order->delivered_at, 'url' => $url]);
            $order->cancelled_at && $events->push(['icon' => 'fa-ban', 'text' => "{$order->number} was cancelled", 'at' => $order->cancelled_at, 'url' => $url]);
        }

        Payment::query()->whereIn('order_id', $ids)->where('status', PaymentStatus::Succeeded->value)->with('order:id,number')->latest('paid_at')->limit(10)->get()
            ->each(fn (Payment $p) => $events->push(['icon' => 'fa-credit-card', 'text' => 'Payment received for '.$p->reference(), 'at' => $p->paid_at, 'url' => route('account.billing')]));

        Refund::query()->whereIn('order_id', $ids)->where('status', RefundStatus::Succeeded->value)->with('order:id,number')->latest('updated_at')->limit(10)->get()
            ->each(fn (Refund $r) => $events->push(['icon' => 'fa-rotate-left', 'text' => 'Refund sent for '.$r->order->number, 'at' => $r->updated_at, 'url' => route('account.billing')]));

        Invoice::query()->visibleTo($user)->latest('issued_at')->limit(10)->get(['id', 'number', 'issued_at'])
            ->each(fn (Invoice $i) => $events->push(['icon' => 'fa-file-invoice', 'text' => "Invoice {$i->number} issued", 'at' => $i->issued_at, 'url' => route('account.billing')]));

        return $events->filter(fn (array $e): bool => $e['at'] !== null)->sortByDesc('at')->take($limit)->values();
    }

    /** Everything the order page shows, loaded at once. */
    public function load(Order $order): Order
    {
        return $order->load([
            'source:id,name_en', 'target:id,name_en', 'user:id,first_name,last_name',
            'files' => fn ($q) => $q->orderBy('id'),
            'shipment', 'review', 'invoice:id,number,status',
            'payments' => fn ($q) => $q->latest(),
            'refunds' => fn ($q) => $q->latest(),
            'assignments' => fn ($q) => $q->latest()->with('linguist:id,first_name,last_name'),
        ]);
    }

    /** The customer's own uploads, and the translation and certificate once released. */
    public function canDownload(Order $order, OrderFile $file): bool
    {
        return $file->order_id === $order->id
            && $order->files_deleted_at === null
            && ($file->kind === OrderFileKind::Source || $file->released_at !== null);
    }

    /** Changes to a delivered order: the team checks the request and sends it back to the linguist. */
    public function requestRevision(Order $order, User $user, string $request): void
    {
        if ($order->status !== OrderStatus::Delivered) {
            throw ValidationException::withMessages(['revision' => 'You can ask for changes once the order is delivered.']);
        }

        if ($order->revision_requested_at !== null) {
            throw ValidationException::withMessages(['revision' => 'We already have your request and are looking at it.']);
        }

        DB::transaction(function () use ($order, $user, $request): void {
            $note = new OrderNote(['body' => "Customer revision request ({$user->email}): {$request}"]);
            $note->forceFill(['order_id' => $order->id, 'admin_id' => null])->save();
            $order->forceFill(['revision_requested_at' => now()])->save();
        });

        $this->activity->order('order.revision_requested', "{$user->email} asked for changes to {$order->number}", $order, [], $user);
        DB::afterCommit(fn () => $this->notifier->revisionRequested($order, $request));
    }

    /** May the files of this order be deleted now? Only once nobody works on them. */
    public function canDeleteFiles(Order $order): bool
    {
        return $order->files_deleted_at === null
            && in_array($order->status, [OrderStatus::Delivered, OrderStatus::Cancelled, OrderStatus::PendingPayment], true)
            && $order->revision_requested_at === null;
    }

    /**
     * "Delete my files": the customer's uploads and the delivered files are removed for good, from storage too.
     * The order itself (number, price, invoice) is kept for accounting.
     */
    public function deleteFiles(Order $order, User $user): int
    {
        if (! $this->canDeleteFiles($order)) {
            throw ValidationException::withMessages(['files' => 'Files can be deleted once the order is delivered or cancelled, and no changes are pending.']);
        }

        $count = DB::transaction(function () use ($order): int {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $files = $order->files()->get();

            foreach ($files as $file) {
                Storage::disk(self::DISK)->delete($file->path);
            }
            $order->files()->delete();

            // The quote's copies of the same documents go too.
            if ($order->quote_id !== null) {
                $order->quote?->files()->get()->each(function ($file): void {
                    Storage::disk(self::DISK)->delete($file->path);
                    $file->delete();
                });
            }

            $order->forceFill(['files_deleted_at' => now()])->save();

            return $files->count();
        });

        $this->storageUsage->flush();

        $this->activity->security('order.files_deleted', "{$user->email} deleted the files of {$order->number} ({$count})", $order, ['count' => $count], $user);

        return $count;
    }

    private function applyTab(Builder $query, string $tab): void
    {
        match ($tab) {
            'active' => $query->whereIn('status', OrderStatus::openValues()),
            'payment' => $query->where('status', OrderStatus::PendingPayment->value),
            'completed' => $query->where('status', OrderStatus::Delivered->value),
            'cancelled' => $query->where('status', OrderStatus::Cancelled->value),
            default => null,
        };
    }

    /** @param list<string> $values */
    private function marks(array $values): string
    {
        return implode(',', array_fill(0, count($values), '?'));
    }
}
