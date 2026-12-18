<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentGateway;
use App\Enums\QuoteStatus;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Quote;
use App\Models\QuoteFile;
use App\Models\User;
use App\Notifications\Orders\QuoteSent;
use App\Services\ActivityLog\ActivityLogService;
use App\Services\Pricing\Money;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Services\Admin\AdminNotificationService;
use App\Services\Admin\StorageUsageService;
use App\Enums\AdminNotificationType;

/**
 * Custom quotes: an admin prices a request and sends the customer a private link.
 * Accepting creates the order (awaiting payment); paying it starts the work like any other order.
 * The link's token is stored only as a SHA-256 hash; sending again replaces it.
 */
class QuoteService
{
    private const DISK = 'local';

    public function __construct(
        private readonly OrderFileService $orderFiles,
        private readonly OrderService $orders,
        private readonly ActivityLogService $activity,
        private readonly AdminNotificationService $adminAlerts,
        private readonly StorageUsageService $storageUsage,
    ) {}

    /**
     * @param  array{q: ?string, status: ?string}  $filters
     * @return LengthAwarePaginator<int, Quote>
     */
    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        return Quote::query()
            ->with(['source', 'target', 'order'])
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['q'] ?? null, fn (Builder $q, string $term) => $q->where(fn (Builder $w) => $w
                ->where('reference', 'like', '%'.$term.'%')
                ->orWhere('customer_email', 'like', '%'.$term.'%')
                ->orWhere('customer_name', 'like', '%'.$term.'%')))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    /** @return array<string, int> */
    public function counts(): array
    {
        $byStatus = Quote::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return ['all' => (int) $byStatus->sum()] + collect(QuoteStatus::cases())->mapWithKeys(fn (QuoteStatus $s): array => [$s->value => (int) ($byStatus[$s->value] ?? 0)])->all();
    }

    /**
     * @param  array<string, mixed>  $data  validated StoreQuoteRequest data (lines: list<{label, amount}>)
     * @param  list<UploadedFile>  $files
     */
    public function create(array $data, array $files, Admin $by): Quote
    {
        return DB::transaction(function () use ($data, $files, $by): Quote {
            $quote = new Quote(Arr::except($data, 'lines'));
            $quote->forceFill(['reference' => $this->newReference(), 'created_by' => $by->id, ...$this->priced($data['lines'])])->save();
            $this->attach($quote, $files);
            $this->activity->order('quote.created', "{$by->name} created quote {$quote->reference}", $quote, ['total_cents' => $quote->total_cents], $by);

            return $quote;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $files
     *
     * @throws ValidationException
     */
    public function update(Quote $quote, array $data, array $files, Admin $by): Quote
    {
        $this->ensureEditable($quote);

        return DB::transaction(function () use ($quote, $data, $files, $by): Quote {
            $quote->fill(Arr::except($data, 'lines'))->forceFill($this->priced($data['lines']))->save();
            $this->attach($quote, $files);
            $this->activity->order('quote.updated', "{$by->name} updated quote {$quote->reference}", $quote, ['total_cents' => $quote->total_cents], $by);

            return $quote;
        });
    }

    /** Email the customer a new private link (an earlier link stops working). @throws ValidationException */
    public function send(Quote $quote, Admin $by): Quote
    {
        $this->ensureEditable($quote);

        if ($quote->valid_until->endOfDay()->isPast()) {
            throw ValidationException::withMessages(['valid_until' => 'This quote has expired. Set a later "valid until" date first.']);
        }

        $token = Str::random(48);
        $quote->forceFill(['status' => QuoteStatus::Sent, 'token_hash' => hash('sha256', $token), 'sent_at' => now()])->save();

        Notification::route('mail', $quote->customer_email)->notify(new QuoteSent($quote, route('quotes.view', $token)));
        $this->activity->order('quote.sent', "{$by->name} sent quote {$quote->reference} to the customer", $quote, [], $by);

        return $quote;
    }

    /** @throws ValidationException */
    public function cancel(Quote $quote, Admin $by): Quote
    {
        $this->ensureEditable($quote);
        $quote->forceFill(['status' => QuoteStatus::Cancelled, 'token_hash' => null])->save();
        $this->activity->order('quote.cancelled', "{$by->name} cancelled quote {$quote->reference}", $quote, [], $by);

        return $quote;
    }

    public function findByToken(string $token): ?Quote
    {
        return strlen($token) === 48
            ? Quote::query()->with(['source', 'target', 'order'])->where('token_hash', hash('sha256', $token))->first()
            : null;
    }

    /**
     * Turn the quote into an order awaiting payment. Used when the customer accepts, or by an admin
     * (the customer then pays from the same link). Accepting twice returns the same order.
     *
     * @param  array{recipient_name?: string, address_line?: string, city?: string, postal_code?: string, country?: string}  $address  needed when shipping is included
     *
     * @throws ValidationException
     */
    public function convert(Quote $quote, array $address, ?Admin $by = null, ?User $customer = null): Order
    {
        // The order shows in the customer's account: the one signed in, or a confirmed account with the quote's email.
        $customer ??= User::query()->where('email', mb_strtolower($quote->customer_email))->whereNotNull('email_verified_at')->first();

        return DB::transaction(function () use ($quote, $address, $by, $customer): Order {
            $quote = Quote::query()->lockForUpdate()->findOrFail($quote->id);

            if ($existing = $quote->order()->first()) {
                return $existing;
            }

            if (! $quote->isOpen() && ! ($by !== null && $quote->status === QuoteStatus::Draft)) {
                throw ValidationException::withMessages(['quote' => 'This quote can no longer be accepted.']);
            }

            if ($quote->shipping_method !== null && blank($address['address_line'] ?? null)) {
                throw ValidationException::withMessages(['address_line' => 'Enter the shipping address for the printed copy.']);
            }

            $order = new Order([
                'customer_name' => $quote->customer_name,
                'customer_email' => $quote->customer_email,
                'customer_phone' => $quote->customer_phone,
                'service_type' => $quote->service_type,
                'quantity' => $quote->quantity,
                'source_language_id' => $quote->source_language_id,
                'target_language_id' => $quote->target_language_id,
                'rush' => $quote->rush,
                'notarization' => $quote->notarization || $quote->apostille,
                'apostille' => $quote->apostille,
                'printed_copy' => $quote->shipping_method !== null,
                'customer_notes' => $quote->request,
                'details' => [
                    'lines' => array_map(fn (array $l): array => ['key' => 'custom', 'label' => $l['label'], 'amount_cents' => $l['amount_cents'], 'note' => null], $quote->lines),
                    'minimum_applied' => false,
                    'turnaround_hours' => $quote->turnaround_hours,
                    'quote' => $quote->reference,
                ],
                'subtotal_cents' => $quote->total_cents,
                'discount_cents' => 0,
                'total_cents' => $quote->total_cents,
            ]);
            $order->forceFill(['quote_id' => $quote->id, 'status' => OrderStatus::PendingPayment, 'user_id' => $customer?->id, 'business_account_id' => $customer?->business_account_id])->save();

            foreach ($quote->files as $file) {
                $this->orderFiles->adopt($order, $file->path, $file->name, $file->mime, $file->size);
            }

            if ($quote->shipping_method !== null) {
                $this->orders->createShipment($order, $quote->shipping_method, null, [
                    'recipient_name' => $address['recipient_name'] ?? $quote->customer_name,
                    'address_line' => (string) $address['address_line'],
                    'city' => (string) ($address['city'] ?? ''),
                    'postal_code' => (string) ($address['postal_code'] ?? ''),
                    'country' => (string) ($address['country'] ?? ''),
                ], 0); // the shipping price is one of the quote's lines
            }

            $quote->forceFill(['status' => QuoteStatus::Accepted, 'accepted_at' => now()])->save();
            $this->activity->order('quote.accepted', ($by ? "{$by->name} converted" : "{$quote->customer_name} accepted")." quote {$quote->reference}: order {$order->number}", $quote, ['order' => $order->number], $by);

            if ($by === null) {
                $this->adminAlerts->notify(
                    AdminNotificationType::QuoteAccepted,
                    $quote->customer_name.' accepted quote :strong. Order '.$order->number.' is waiting for payment.',
                    (string) $quote->reference,
                    route('admin.orders.show', $order, false),
                );
            }

            return $order;
        });
    }

    /** @throws ValidationException|\App\Services\Payments\PaymentException */
    public function pay(Order $order, PaymentGateway $gateway): Payment
    {
        return $this->orders->retryPayment($order, $gateway);
    }

    public function download(QuoteFile $file): StreamedResponse
    {
        abort_unless(Storage::disk(self::DISK)->exists($file->path), 404);

        return Storage::disk(self::DISK)->download($file->path, $file->name, ['Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff']);
    }

    /** @throws ValidationException */
    public function removeFile(QuoteFile $file): void
    {
        $this->ensureEditable($file->quote);
        Storage::disk(self::DISK)->delete($file->path);
        $file->delete();
        $this->storageUsage->flush();
    }

    /** @throws ValidationException */
    private function ensureEditable(Quote $quote): void
    {
        if (! in_array($quote->status, [QuoteStatus::Draft, QuoteStatus::Sent], true)) {
            throw ValidationException::withMessages(['quote' => "This quote is {$quote->status->label()} and can't be changed."]);
        }
    }

    /**
     * @param  list<array{label: string, amount: string}>  $lines
     * @return array{lines: list<array{label: string, amount_cents: int}>, total_cents: int}
     */
    private function priced(array $lines): array
    {
        $priced = array_values(array_map(fn (array $l): array => ['label' => trim($l['label']), 'amount_cents' => Money::toCents((string) $l['amount'])], $lines));

        return ['lines' => $priced, 'total_cents' => array_sum(array_column($priced, 'amount_cents'))];
    }

    /** @param list<UploadedFile> $files */
    private function attach(Quote $quote, array $files): void
    {
        foreach ($files as $file) {
            $path = $file->store('quote-files/'.$quote->id, self::DISK);
            $record = new QuoteFile;
            $record->forceFill([
                'quote_id' => $quote->id,
                'path' => $path,
                'name' => mb_substr(trim((string) preg_replace('/[^\pL\pN ._-]+/u', '', pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME))) ?: 'document', 0, 120).'.'.$file->extension(),
                'mime' => (string) $file->getMimeType(),
                'size' => (int) $file->getSize(),
            ])->save();
        }

        if ($files !== []) {
            $this->storageUsage->flush();
        }
    }

    private function newReference(): string
    {
        do {
            $reference = 'Q-'.random_int(100000, 999999);
        } while (Quote::query()->where('reference', $reference)->exists());

        return $reference;
    }
}
