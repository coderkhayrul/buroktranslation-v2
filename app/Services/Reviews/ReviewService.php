<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use App\Services\ActivityLog\ActivityLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\Admin\AdminNotificationService;
use App\Enums\AdminNotificationType;

/**
 * Reviews of delivered orders: customers write them, the team approves, hides, features and replies.
 * Only approved reviews are public; featured ones are picked for the homepage.
 */
class ReviewService
{
    public const TABS = ['pending' => 'Waiting', 'approved' => 'Published', 'featured' => 'Featured', 'hidden' => 'Hidden', 'all' => 'All'];

    public function __construct(
        private readonly ActivityLogService $activity,
        private readonly AdminNotificationService $adminAlerts,
    ) {}

    /** @param array{q: ?string, tab: string, rating: ?int} $filters */
    public function paginate(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        return Review::query()
            ->with(['order:id,number,service_type,source_language_id,target_language_id,purpose', 'order.source:id,name_en', 'order.target:id,name_en', 'user:id,first_name,last_name,email'])
            ->when($filters['tab'] === 'featured', fn (Builder $q) => $q->featured())
            ->when(in_array($filters['tab'], ['pending', 'approved', 'hidden'], true), fn (Builder $q) => $q->where('status', $filters['tab']))
            ->when($filters['rating'], fn (Builder $q, int $rating) => $q->where('rating', $rating))
            ->when($filters['q'], function (Builder $q, string $term): void {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn (Builder $inner) => $inner->where('title', 'like', $like)->orWhere('body', 'like', $like)->orWhere('author_name', 'like', $like)
                    ->orWhereHas('order', fn (Builder $order) => $order->where('number', 'like', $like)));
            })
            ->latest()
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** @return array<string, int|float> */
    public function counts(): array
    {
        $row = Review::query()->toBase()->selectRaw(
            'count(*) as total, sum(case when status = ? then 1 else 0 end) as pending, sum(case when status = ? then 1 else 0 end) as approved, sum(case when status = ? and is_featured = 1 then 1 else 0 end) as featured, sum(case when status = ? then 1 else 0 end) as hidden, avg(case when status = ? then rating end) as average',
            [ReviewStatus::Pending->value, ReviewStatus::Approved->value, ReviewStatus::Approved->value, ReviewStatus::Hidden->value, ReviewStatus::Approved->value],
        )->first();

        return [
            'all' => (int) $row->total,
            'pending' => (int) $row->pending,
            'approved' => (int) $row->approved,
            'featured' => (int) $row->featured,
            'hidden' => (int) $row->hidden,
            'average' => round((float) $row->average, 1),
        ];
    }

    /** May this customer review this order now? */
    public function canReview(Order $order, User $user): bool
    {
        return $order->user_id === $user->id && $order->status === OrderStatus::Delivered && ! $order->review()->exists();
    }

    /** @param array{rating: int, title: string, body: string, author_location?: ?string} $data */
    public function submit(Order $order, User $user, array $data): Review
    {
        if ($order->user_id !== $user->id || $order->status !== OrderStatus::Delivered) {
            throw ValidationException::withMessages(['review' => 'You can review an order once it is delivered.']);
        }

        $review = DB::transaction(function () use ($order, $user, $data): Review {
            Order::query()->lockForUpdate()->findOrFail($order->id); // one review per order, even on a double click

            if ($order->review()->exists()) {
                throw ValidationException::withMessages(['review' => 'You already reviewed this order.']);
            }

            $review = new Review($data);
            $review->forceFill(['order_id' => $order->id, 'user_id' => $user->id, 'author_name' => $user->shortName()])->save();

            return $review;
        });

        $this->activity->order('review.submitted', "{$user->email} reviewed {$order->number} ({$review->rating}/5)", $review, [], $user);
        $this->adminAlerts->notify(
            AdminNotificationType::ReviewPending,
            'New '.$review->rating.'-star review from :strong is waiting for moderation.',
            (string) $review->author_name,
            route('admin.reviews.show', $review, false),
        );

        return $review;
    }

    public function approve(Review $review, Admin $by): Review
    {
        return $this->moderate($review, ReviewStatus::Approved, $by);
    }

    /** Hidden reviews are never shown and can't stay featured. */
    public function hide(Review $review, Admin $by): Review
    {
        return $this->moderate($review, ReviewStatus::Hidden, $by);
    }

    public function feature(Review $review, bool $featured, Admin $by): Review
    {
        if ($featured && $review->status !== ReviewStatus::Approved) {
            throw ValidationException::withMessages(['review' => 'Publish the review before featuring it.']);
        }

        $review->forceFill(['is_featured' => $featured])->save();
        $this->activity->admin($featured ? 'review.featured' : 'review.unfeatured', ($featured ? 'Featured' : 'Unfeatured')." the review of {$review->order->number}", $review, [], $by);

        return $review;
    }

    /** A public reply under the review (empty removes it). */
    public function reply(Review $review, ?string $reply, Admin $by): Review
    {
        $reply = filled($reply) ? trim((string) $reply) : null;
        $review->forceFill(['reply' => $reply, 'replied_at' => $reply === null ? null : now(), 'replied_by_admin_id' => $reply === null ? null : $by->id])->save();
        $this->activity->admin($reply === null ? 'review.reply_removed' : 'review.replied', ($reply === null ? 'Removed the reply to' : 'Replied to')." the review of {$review->order->number}", $review, [], $by);

        return $review;
    }

    /** @return list<string> "Certified", "Spanish to English", "Immigration" */
    public function tags(Review $review): array
    {
        $order = $review->order;

        return array_values(array_filter([
            $order?->service_type->label(),
            $order?->source && $order->target ? $order->source->name_en.' to '.$order->target->name_en : null,
            $order?->purpose?->label(),
        ]));
    }

    private function moderate(Review $review, ReviewStatus $status, Admin $by): Review
    {
        $review->forceFill([
            'status' => $status,
            'moderated_at' => now(),
            'is_featured' => $status === ReviewStatus::Approved && $review->is_featured,
        ])->save();

        $this->activity->admin('review.'.$status->value, "{$status->label()}: the review of {$review->order->number}", $review, [], $by);

        return $review;
    }
}
