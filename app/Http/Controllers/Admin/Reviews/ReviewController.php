<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Reviews;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Reviews\ModerateReviewRequest;
use App\Http\Requests\Admin\Reviews\ReplyReviewRequest;
use App\Http\Requests\Admin\Reviews\ReviewIndexRequest;
use App\Models\Review;
use App\Services\Reviews\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviews) {}

    public function index(ReviewIndexRequest $request): View
    {
        Gate::forUser($request->user('admin'))->authorize('viewAny', Review::class);

        return view('admin.reviews.index', [
            'reviews' => $this->reviews->paginate($request->filters()),
            'counts' => $this->reviews->counts(),
            'filters' => $request->filters(),
            'service' => $this->reviews,
        ]);
    }

    public function show(Review $review): View
    {
        Gate::forUser(auth('admin')->user())->authorize('view', $review);
        $review->load(['order.source:id,name_en', 'order.target:id,name_en', 'user', 'repliedBy:id,name']);

        return view('admin.reviews.show', ['review' => $review, 'tags' => $this->reviews->tags($review)]);
    }

    public function moderate(ModerateReviewRequest $request, Review $review): RedirectResponse
    {
        Gate::forUser($request->user('admin'))->authorize('moderate', $review);
        $admin = $request->user('admin');

        match ($request->validated('action')) {
            'approve' => $this->reviews->approve($review, $admin),
            'hide' => $this->reviews->hide($review, $admin),
            'feature' => $this->reviews->feature($review, true, $admin),
            'unfeature' => $this->reviews->feature($review, false, $admin),
        };

        return back()->with('status', match ($request->validated('action')) {
            'approve' => 'Review published.',
            'hide' => 'Review hidden.',
            'feature' => 'Review featured on the homepage.',
            'unfeature' => 'Review no longer featured.',
        });
    }

    public function reply(ReplyReviewRequest $request, Review $review): RedirectResponse
    {
        Gate::forUser($request->user('admin'))->authorize('moderate', $review);
        $this->reviews->reply($review, $request->validated('reply'), $request->user('admin'));

        return back()->with('status', filled($request->validated('reply')) ? 'Reply saved.' : 'Reply removed.');
    }
}
