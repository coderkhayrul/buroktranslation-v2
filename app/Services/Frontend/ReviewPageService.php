<?php

declare(strict_types=1);

namespace App\Services\Frontend;

use App\Models\Review;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/** The public /reviews page: rating summary, the featured quote and the published reviews. */
class ReviewPageService
{
    private const RELATIONS = ['order:id,service_type,source_language_id,target_language_id,purpose', 'order.source:id,name_en', 'order.target:id,name_en'];

    /**
     * Average, count and the share of each star rating (5 → 1), in percent.
     *
     * @return array{average: float, count: int, distribution: array<int, float>}
     */
    public function summary(): array
    {
        $counts = Review::query()->published()->selectRaw('rating, COUNT(*) as total')->groupBy('rating')->pluck('total', 'rating')->map(fn ($n): int => (int) $n);
        $total = (int) $counts->sum();
        $distribution = [];

        foreach ([5, 4, 3, 2, 1] as $stars) {
            $distribution[$stars] = $total > 0 ? round(($counts[$stars] ?? 0) / $total * 100, 1) : 0.0;
        }

        return [
            'average' => $total > 0 ? round($counts->map(fn (int $n, $stars): int => $n * (int) $stars)->sum() / $total, 1) : 0.0,
            'count' => $total,
            'distribution' => $distribution,
        ];
    }

    /** The newest featured review, for the quote under the header. */
    public function featured(): ?Review
    {
        return Review::query()->featured()->with(self::RELATIONS)->latest('moderated_at')->latest('id')->first();
    }

    /** Published reviews, newest first; reviews.js filters, sorts and reveals them within the page. */
    public function paginate(int $perPage = 60): LengthAwarePaginator
    {
        return Review::query()->published()->with(self::RELATIONS)->latest()->latest('id')->paginate($perPage)->withQueryString();
    }

    /** The newest reviews for the AggregateRating schema. @return Collection<int, Review> */
    public function forSchema(int $limit = 5): Collection
    {
        return Review::query()->published()->latest()->limit($limit)->get(['id', 'rating', 'title', 'body', 'author_name', 'created_at']);
    }

    /** "Spanish to English", or null when the order has no language pair. */
    public function pair(Review $review): ?string
    {
        return $review->order?->source && $review->order->target ? $review->order->source->name_en.' to '.$review->order->target->name_en : null;
    }

    /** reviews.js filter key: the order's purpose (immigration, academic, legal, business, medical). */
    public function filterKey(Review $review): string
    {
        return $review->order?->purpose?->value ?? 'other';
    }
}
