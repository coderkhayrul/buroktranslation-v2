<?php

declare(strict_types=1);

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Seo\SitemapService;
use Illuminate\Http\Response;

/** Route-backed sitemap.xml and robots.txt. */
class SeoController extends Controller
{
    public function __construct(private readonly SitemapService $sitemap) {}

    public function sitemap(): Response
    {
        return response()
            ->view('seo.sitemap', ['entries' => $this->sitemap->entries()])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        return response($this->sitemap->robotsTxt(), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
