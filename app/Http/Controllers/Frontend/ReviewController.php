<?php

declare(strict_types=1);

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Frontend\PageSeoService;
use App\Services\Frontend\ReviewPageService;
use App\Services\Seo\SchemaService;
use Illuminate\View\View;

/** Published customer reviews (reviews are written from a delivered order in the customer's account). */
class ReviewController extends Controller
{
    public function __invoke(ReviewPageService $reviews, PageSeoService $seo, SchemaService $schema): View
    {
        $summary = $reviews->summary();
        $page = $reviews->paginate();

        return view('pages.reviews', [
            'summary' => $summary,
            'featured' => $page->currentPage() === 1 ? $reviews->featured() : null,
            'reviewList' => $page,
            'reviewData' => $reviews,
            'pageSeo' => $seo->meta('reviews', array_filter([
                'prev' => $page->previousPageUrl(),
                'next' => $page->nextPageUrl(),
                'canonical' => $page->currentPage() > 1 ? $page->url($page->currentPage()) : url('/reviews'),
            ])),
            'pageSchemas' => $seo->schemas(['Customer reviews' => null], [
                $schema->aggregateRating($summary['average'], $summary['count'], $reviews->forSchema()),
            ]),
        ]);
    }
}
