<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\AssignmentStatus;
use App\Enums\DocumentFileKind;
use App\Enums\OrderFileKind;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderPurpose;
use App\Enums\OrderStatus;
use App\Enums\PaymentGateway;
use App\Enums\ServiceType;
use App\Enums\ShipmentStatus;
use App\Enums\ShippingMethod;
use App\Models\Admin;
use App\Models\Assignment;
use App\Models\Linguist;
use App\Models\Order;
use App\Models\OrderFile;
use App\Models\OrderNote;
use App\Models\PromoCode;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ActivityLog\ActivityLogService;
use App\Services\Documents\DocumentAnalysisException;
use App\Services\Documents\DocumentAnalyzerService;
use App\Services\Linguist\AssignmentService;
use App\Services\Payments\PaymentService;
use App\Services\Pricing\PricingService;
use App\Services\Pricing\Quote as PriceQuote;
use App\Services\Pricing\QuoteInput;
use App\Services\Pricing\QuoteLine;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\Admin\AdminNotificationService;
use App\Enums\AdminNotificationType;
use App\Services\Pricing\Money;

/**
 * Orders: placing one from the public form, and everything admins do with it afterwards
 * (pipeline steps, notes, revisions, the certificate, choosing what the customer receives, cancelling).
 */
class OrderService
{
    /** Admin list tabs, in the sidebar's order. */
    public const TABS = ['all', 'unassigned', 'in-progress', 'due-today', 'completed', 'cancelled'];

    public function __construct(
        private readonly PricingService $pricing,
        private readonly PaymentService $payments,
        private readonly OrderFileService $files,
        private readonly OrderStatusService $status,
        private readonly OrderNotifier $notifier,
        private readonly AssignmentService $assignments,
        private readonly DocumentAnalyzerService $analyzer,
        private readonly ActivityLogService $activity,
        private readonly AdminNotificationService $adminAlerts,
    ) {}

    // ------------------------------------------------------------------ lists

    /**
     * @param  array{tab: string, q: ?string}  $filters
     * @return LengthAwarePaginator<int, Order>
     */
    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        $query = Order::query()
            ->with(['source', 'target', 'assignments' => fn ($a) => $a->whereIn('status', AssignmentStatus::activeValues())->with('linguist')])
            ->when($filters['q'] ?? null, function (Builder $q, string $term): void {
                $q->where(fn (Builder $w) => $w->where('number', 'like', '%'.$term.'%')
                    ->orWhere('customer_email', 'like', '%'.$term.'%')
                    ->orWhere('customer_name', 'like', '%'.$term.'%'));
            });

        $this->applyTab($query, $filters['tab']);

        $sorted = in_array($filters['tab'], ['in-progress', 'due-today', 'unassigned'], true)
            ? $query->orderBy('due_at')
            : $query->latest();

        return $sorted->paginate($perPage)->withQueryString();
    }

    /** @return array<string, int> count per tab */
    public function counts(): array
    {
        return collect(self::TABS)->mapWithKeys(function (string $tab): array {
            $query = Order::query();
            $this->applyTab($query, $tab);

            return [$tab => $query->count()];
        })->all();
    }

    /** @return array{open: int, unassigned: int, due_today: int, to_ship: int} the sidebar badges */
    public function sidebarCounts(): array
    {
        $count = function (string $tab): int {
            $query = Order::query();
            $this->applyTab($query, $tab);

            return $query->count();
        };

        return [
            'open' => $count('in-progress'),
            'unassigned' => $count('unassigned'),
            'due_today' => $count('due-today'),
            'to_ship' => Shipment::query()->where('status', ShipmentStatus::Ready->value)->count(),
        ];
    }

    /** @param Builder<Order> $query */
    private function applyTab(Builder $query, string $tab): void
    {
        $zone = (string) config('app.display_timezone', 'UTC');

        match ($tab) {
            'unassigned' => $query->unassigned(),
            'in-progress' => $query->whereIn('status', OrderStatus::openValues()),
            'due-today' => $query->whereIn('status', OrderStatus::openValues())->whereBetween('due_at', [
                now($zone)->startOfDay()->utc(), now($zone)->endOfDay()->utc(),
            ]),
            'completed' => $query->where('status', OrderStatus::Delivered->value),
            'cancelled' => $query->where('status', OrderStatus::Cancelled->value),
            default => null,
        };
    }

    // ------------------------------------------------------------------ placing an order (public form)

    /**
     * Price the order on the server and save it with its documents (awaiting payment).
     *
     * @param  array<string, mixed>  $data  validated PlaceOrderRequest data
     * @param  list<array{file: UploadedFile, pages: ?int}>  $documents
     *
     * @throws ValidationException
     */
    public function place(array $data, array $documents, ?PaymentGateway $gateway, ?User $user): Order
    {
        // No gateway: a Net-30 business order, billed on the company's monthly invoice.
        $onAccount = $gateway === null;

        if ($onAccount && $user?->businessAccount?->canOrderOnAccount() !== true) {
            throw ValidationException::withMessages(['payment' => 'Choose a payment method.']);
        }

        $service = ServiceType::from($data['service']);
        $pages = array_sum(array_column($documents, 'pages'));
        $input = QuoteInput::fromArray([
            'service' => $service->value,
            'pages' => $service === ServiceType::Certified ? $pages : null,
            'words' => $service === ServiceType::Standard ? (int) $data['words'] : null,
            'rush' => (bool) ($data['rush'] ?? false),
            'notarization' => (bool) ($data['notarization'] ?? false),
            'apostille' => (bool) ($data['apostille'] ?? false),
            'printed_copy' => (bool) ($data['printed_copy'] ?? false),
            'shipping_method' => $data['shipping_method'] ?? null,
            'promo_code' => $data['promo_code'] ?? null,
        ])->withBusinessRates($user?->businessAccount);
        $price = $this->pricing->quote($input);

        if ($input->promoCode !== null && ! $price->promo?->applied) {
            throw ValidationException::withMessages(['promo_code' => $price->promo?->message ?? "That code can't be used."]);
        }

        // Read each document before saving anything: the analyzer's count is kept for the team to check.
        $counts = array_map(fn (array $doc): array => $this->count($doc['file']) + ['pages' => $doc['pages']], $documents);

        return DB::transaction(function () use ($data, $documents, $counts, $service, $input, $price, $gateway, $user, $onAccount): Order {
            $order = new Order([
                'user_id' => $user?->id,
                'customer_name' => $data['full_name'],
                'customer_email' => mb_strtolower($data['email']),
                'customer_phone' => $data['phone'] ?? null,
                'service_type' => $service,
                'quantity' => $price->quantity,
                'source_language_id' => $data['source_language_id'],
                'target_language_id' => $data['target_language_id'],
                'purpose' => OrderPurpose::from($data['purpose']),
                'rush' => $input->rush,
                'notarization' => $input->notarization || $input->apostille, // the apostille includes notarization
                'apostille' => $input->apostille,
                'printed_copy' => $input->printedCopy,
                'name_spelling' => $data['name_spelling'] ?? null,
                'customer_notes' => $data['notes'] ?? null,
                'notify_email' => true,
                'notify_sms' => filled($data['phone'] ?? null) && (bool) ($data['notify_sms'] ?? false),
                'details' => $this->details($price, $input),
                'promo_code_id' => $price->promo?->applied ? $price->promo->promo?->id : null,
                'promo_code' => $price->promo?->applied ? $price->promo->code : null,
                'subtotal_cents' => $price->subtotalCents,
                'discount_cents' => $price->discountCents,
                'total_cents' => $price->totalCents,
            ]);
            $order->forceFill([
                'payment_gateway' => $gateway,
                'business_account_id' => $user?->business_account_id,
                'payment_status' => $onAccount ? OrderPaymentStatus::OnAccount : OrderPaymentStatus::Unpaid,
            ])->save();

            foreach ($documents as $i => $doc) {
                $this->files->store($order, $doc['file'], OrderFileKind::Source, null, null, $counts[$i]);
            }

            if ($input->printedCopy) {
                $this->createShipment($order, $input->shippingMethod, $price, [
                    'recipient_name' => $data['full_name'],
                    'address_line' => $data['ship_address'],
                    'city' => $data['ship_city'],
                    'postal_code' => $data['ship_zip'],
                    'country' => $data['ship_country'],
                ]);
            }

            $this->activity->order('order.created', "{$order->customer_name} placed {$order->number}", $order, ['total_cents' => $order->total_cents, 'on_account' => $onAccount]);

            if (! $onAccount && $gateway === PaymentGateway::BankTransfer) {
                $this->adminAlerts->notify(
                    AdminNotificationType::OrderAwaitingTransfer,
                    'New order :strong from '.$order->customer_name.' is waiting for a bank transfer of '.Money::display((int) $order->total_cents).'.',
                    (string) $order->number,
                    route('admin.orders.show', $order, false),
                );
            }

            if ($onAccount) {
                if ($order->promo_code_id !== null) {
                    PromoCode::query()->whereKey($order->promo_code_id)->increment('redemptions_count'); // paid later, used now
                }

                $this->status->markPaid($order); // work starts now; the money comes with the monthly invoice
            }

            return $order;
        });
    }

    /**
     * Start paying a new order (outside any transaction: the gateway call can be slow).
     * If the gateway refuses, nothing was charged: the order is closed so the customer can simply try again.
     *
     * @throws \App\Services\Payments\PaymentException
     */
    public function startPayment(Order $order, PaymentGateway $gateway): \App\Models\Payment
    {
        try {
            return $this->payments->start($order, $gateway);
        } catch (\App\Services\Payments\PaymentException $e) {
            $this->status->move($order, OrderStatus::Cancelled, [OrderStatus::PendingPayment], null, ['cancel_reason' => 'Payment could not start: '.mb_substr($e->getMessage(), 0, 400)]);

            throw $e;
        }
    }

    /** @return array{analyzed_pages: ?int, words: ?int} */
    private function count(UploadedFile $file): array
    {
        try {
            $analysis = $this->analyzer->analyze($file, DocumentFileKind::fromExtension((string) $file->extension()));

            return ['analyzed_pages' => $analysis->pages, 'words' => $analysis->words];
        } catch (DocumentAnalysisException) {
            return ['analyzed_pages' => null, 'words' => null];
        }
    }

    /** @return array<string, mixed> what was priced, kept with the order */
    public function details(PriceQuote $price, QuoteInput $input): array
    {
        return [
            'lines' => array_map(fn (QuoteLine $l): array => ['key' => $l->key, 'label' => $l->label, 'amount_cents' => $l->amountCents, 'note' => $l->note], $price->lines),
            'minimum_applied' => $price->minimumApplied,
            'turnaround_hours' => Turnaround::hours($price->service, $price->quantity, $input->rush),
        ];
    }

    /** @param array{recipient_name: string, address_line: string, city: string, postal_code: string, country: string} $address */
    public function createShipment(Order $order, ShippingMethod $method, ?PriceQuote $price, array $address, ?int $feeCents = null): Shipment
    {
        $line = $price === null ? null : collect($price->lines)->first(fn (QuoteLine $l): bool => $l->key === 'printed_copy');

        $shipment = new Shipment($address);
        $shipment->forceFill([
            'order_id' => $order->id,
            'method' => $method,
            'fee_cents' => $feeCents ?? $line?->amountCents ?? 0,
            'status' => ShipmentStatus::Pending,
        ])->save();

        return $shipment;
    }

    /**
     * Pay an order still awaiting payment (a cancelled or failed checkout, or a quote). An open payment
     * for the same method is reused.
     *
     * @throws ValidationException|\App\Services\Payments\PaymentException
     */
    public function retryPayment(Order $order, PaymentGateway $gateway): \App\Models\Payment
    {
        if ($order->status !== OrderStatus::PendingPayment || $order->isPaid()) {
            throw ValidationException::withMessages(['payment' => 'This order is already paid.']);
        }

        $order->forceFill(['payment_gateway' => $gateway])->save();

        return $this->payments->start($order, $gateway);
    }

    // ------------------------------------------------------------------ admin actions

    /** Move to the next pipeline step (received -> files checked -> translating -> in review). @throws ValidationException */
    public function advance(Order $order, Admin $by): Order
    {
        $next = $order->status->next();

        if ($next === null || ! $this->status->move($order, $next, [$order->status], $by)) {
            throw ValidationException::withMessages(['status' => "This order is {$order->status->label()}, so it can't move to the next step from here."]);
        }

        return $order;
    }

    public function addNote(Order $order, Admin $by, string $body): OrderNote
    {
        $note = new OrderNote(['body' => $body]);
        $note->forceFill(['order_id' => $order->id, 'admin_id' => $by->id])->save();

        return $note;
    }

    /** The team's certificate (or a corrected translation) uploaded on the order page. */
    public function uploadDeliverable(Order $order, UploadedFile $file, OrderFileKind $kind, Admin $by): OrderFile
    {
        $record = $this->files->store($order, $file, $kind, $by);
        $this->activity->order('order.file_uploaded', "{$by->name} uploaded a {$kind->label()} to {$order->number}", $order, ['file' => $record->uuid], $by);

        return $record;
    }

    /**
     * Release the chosen translations / certificates to the customer and mark the order delivered.
     * The linguist's delivered assignment is approved at the same time.
     *
     * @param  list<string>  $fileUuids
     *
     * @throws ValidationException
     */
    public function deliver(Order $order, array $fileUuids, Admin $by): Order
    {
        $chosen = $order->files()->whereIn('uuid', $fileUuids)->where('kind', '!=', OrderFileKind::Source->value)->get();

        if ($chosen->isEmpty() || $chosen->count() !== count(array_unique($fileUuids))) {
            throw ValidationException::withMessages(['files' => 'Choose the translated files to send to the customer.']);
        }

        if (! $chosen->contains(fn (OrderFile $f): bool => $f->kind === OrderFileKind::Translation)) {
            throw ValidationException::withMessages(['files' => 'Include the translated document.']);
        }

        if ($order->service_type === ServiceType::Certified && ! $chosen->contains(fn (OrderFile $f): bool => $f->kind === OrderFileKind::Certificate)) {
            throw ValidationException::withMessages(['files' => 'This is a certified translation: include the signed certificate.']);
        }

        $delivered = DB::transaction(function () use ($order, $chosen, $by): bool {
            if (! $this->status->move($order, OrderStatus::Delivered, [OrderStatus::Translating, OrderStatus::InReview], $by)) {
                return false;
            }

            // Only what was chosen this time is shown to the customer (a revision replaces the earlier files).
            $order->files()->where('kind', '!=', OrderFileKind::Source->value)->whereNotIn('id', $chosen->modelKeys())->update(['released_at' => null]);
            OrderFile::query()->whereKey($chosen->modelKeys())->update(['released_at' => now()]);

            $order->shipment()->where('status', ShipmentStatus::Pending->value)->update(['status' => ShipmentStatus::Ready->value]);

            return true;
        });

        if (! $delivered) {
            throw ValidationException::withMessages(['status' => "This order is {$order->status->label()}: only orders being translated or in review can be delivered."]);
        }

        $order->assignments()->where('status', AssignmentStatus::Delivered->value)->get()
            ->each(fn (Assignment $a) => $this->assignments->complete($a, $by));

        $this->notifier->delivered($order);

        return $order;
    }

    /**
     * A revision: the order goes back to translating, and the linguist who delivered gets the request.
     *
     * @throws ValidationException
     */
    public function requestRevision(Order $order, Admin $by, string $note, bool $fromCustomer): Order
    {
        if (! in_array($order->status, [OrderStatus::InReview, OrderStatus::Delivered], true)) {
            throw ValidationException::withMessages(['revision' => 'Revisions can be requested once the translation is in review or delivered.']);
        }

        $assignment = $order->assignments()->whereIn('status', [AssignmentStatus::Delivered->value, AssignmentStatus::Completed->value])->latest('delivered_at')->first();

        if ($assignment?->status === AssignmentStatus::Completed) {
            // Approved already: reopen it so the same linguist can deliver again.
            $assignment->forceFill(['status' => AssignmentStatus::Delivered, 'completed_at' => null])->save();
        }

        if ($assignment !== null) {
            $this->assignments->requestRevision($assignment, $by, $note, $fromCustomer); // also moves the order back
        } else {
            $this->status->move($order, OrderStatus::Translating, [OrderStatus::InReview, OrderStatus::Delivered], $by);
        }

        $this->addNote($order, $by, ($fromCustomer ? 'Customer revision: ' : 'Revision: ').$note);
        $order->forceFill(['revision_requested_at' => null])->save(); // the customer's request is being handled

        return $order->refresh();
    }

    /** Cancel the order and any linguist work on it. Money is refunded separately (Finance -> Payments). @throws ValidationException */
    public function cancel(Order $order, Admin $by, string $reason): Order
    {
        if (! $this->status->move($order, OrderStatus::Cancelled, [OrderStatus::PendingPayment, ...array_map(fn (string $v) => OrderStatus::from($v), OrderStatus::openValues())], $by, ['cancel_reason' => $reason])) {
            throw ValidationException::withMessages(['status' => "This order is {$order->status->label()} and can't be cancelled."]);
        }

        $order->assignments()->whereIn('status', AssignmentStatus::activeValues())->get()
            ->each(fn (Assignment $a) => $this->assignments->cancel($a, $by, 'Order cancelled: '.$reason));
        $order->shipment()->whereIn('status', [ShipmentStatus::Pending->value, ShipmentStatus::Ready->value])->update(['status' => ShipmentStatus::Cancelled->value]);

        return $order;
    }

    /**
     * Give the order to another linguist: the current work is cancelled, then a new offer is sent.
     *
     * @param  array{source_language_id: int, target_language_id: int, units: int, rate: ?string, due_at: \DateTimeInterface, instructions: ?string}  $data
     *
     * @throws ValidationException
     */
    public function assign(Order $order, Linguist $linguist, array $data, Admin $by, ?string $reassignReason): Assignment
    {
        if (! $order->status->isOpen()) {
            throw ValidationException::withMessages(['linguist_id' => 'Only paid orders that are not finished can be assigned.']);
        }

        if ($reassignReason !== null) {
            $order->assignments()->whereIn('status', AssignmentStatus::activeValues())->get()
                ->each(fn (Assignment $a) => $this->assignments->cancel($a, $by, 'Reassigned: '.$reassignReason));
        }

        return $this->assignments->assign($order, $linguist, $data, [], $by);
    }

    /** Due date changed by an admin (shown on the tracking page). */
    public function reschedule(Order $order, Carbon $dueAt, Admin $by): Order
    {
        $order->forceFill(['due_at' => $dueAt])->save();
        $this->activity->order('order.rescheduled', "{$by->name} changed the due date of {$order->number}", $order, ['due_at' => $dueAt->toIso8601String()], $by);

        return $order;
    }
}
