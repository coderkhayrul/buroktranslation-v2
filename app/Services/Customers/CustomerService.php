<?php

declare(strict_types=1);

namespace App\Services\Customers;

use App\Enums\AccountType;
use App\Enums\CustomerStatus;
use App\Enums\OrderStatus;
use App\Models\Admin;
use App\Models\Order;
use App\Models\User;
use App\Services\ActivityLog\ActivityLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Customer accounts for the admin panel: lists, history and the account status. */
class CustomerService
{
    public const TABS = ['all' => 'All', 'personal' => 'Personal', 'business' => 'Business', 'suspended' => 'Suspended'];

    public function __construct(private readonly ActivityLogService $activity) {}

    /** @param array{q: ?string, tab: string} $filters */
    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        $query = User::query()
            ->with('businessAccount:id,name')
            ->withCount('orders')
            ->withSum('orders as paid_cents', 'paid_cents')
            ->withMax('orders as last_order_at', 'created_at');

        $this->applyTab($query, $filters['tab']);

        // Every word must match a name, the email, the phone or the company ("maria lopez" finds Maria Lopez).
        foreach (array_slice(preg_split('/\s+/', (string) $filters['q'], -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 5) as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $query->where(fn (Builder $q) => $q
                ->where('email', 'like', $like)
                ->orWhere('first_name', 'like', $like)
                ->orWhere('last_name', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('company_name', 'like', $like));
        }

        return $query->latest()->latest('id')->paginate($perPage)->withQueryString();
    }

    /** @return array<string, int> */
    public function counts(): array
    {
        $row = User::query()->toBase()->selectRaw(
            'count(*) as total, sum(case when account_type = ? then 1 else 0 end) as personal, sum(case when account_type = ? then 1 else 0 end) as business, sum(case when status = ? then 1 else 0 end) as suspended',
            [AccountType::Personal->value, AccountType::Business->value, CustomerStatus::Suspended->value],
        )->first();

        return ['all' => (int) $row->total, 'personal' => (int) $row->personal, 'business' => (int) $row->business, 'suspended' => (int) $row->suspended];
    }

    /** @return array{orders: int, open: int, paid_cents: int, refunded_cents: int, last_order_at: ?string} */
    public function stats(User $customer): array
    {
        $row = $customer->orders()->toBase()->selectRaw(
            'count(*) as orders, sum(case when status in ('.implode(',', array_fill(0, count(OrderStatus::openValues()), '?')).') then 1 else 0 end) as open, coalesce(sum(paid_cents), 0) as paid, coalesce(sum(refunded_cents), 0) as refunded, max(created_at) as last_order_at',
            OrderStatus::openValues(),
        )->first();

        return [
            'orders' => (int) $row->orders,
            'open' => (int) $row->open,
            'paid_cents' => (int) $row->paid,
            'refunded_cents' => (int) $row->refunded,
            'last_order_at' => $row->last_order_at,
        ];
    }

    public function orders(User $customer, int $perPage = 10): LengthAwarePaginator
    {
        return $customer->orders()
            ->with(['source:id,name_en', 'target:id,name_en'])
            ->latest()
            ->latest('id')
            ->paginate($perPage, ['*'], 'orders')
            ->withQueryString();
    }

    /** Suspend (they are signed out and can't sign in) or restore a customer. */
    public function setStatus(User $customer, CustomerStatus $status, ?string $reason, Admin $by): User
    {
        if ($customer->status === $status) {
            return $customer;
        }

        DB::transaction(function () use ($customer, $status): void {
            $customer->forceFill(['status' => $status])->save();

            if ($status === CustomerStatus::Suspended) {
                $customer->setRememberToken(Str::random(60)); // "remember me" cookies stop working
                $customer->save();
            }
        });

        $verb = $status === CustomerStatus::Suspended ? 'Suspended' : 'Restored';
        $this->activity->security('customer.'.$status->value, "{$verb} customer {$customer->email}", $customer, array_filter(['reason' => $reason]), $by);

        return $customer;
    }

    private function applyTab(Builder $query, string $tab): void
    {
        match ($tab) {
            'personal' => $query->where('account_type', AccountType::Personal->value),
            'business' => $query->where('account_type', AccountType::Business->value),
            'suspended' => $query->where('status', CustomerStatus::Suspended->value),
            default => null,
        };
    }
}
