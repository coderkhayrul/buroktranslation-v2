<?php

declare(strict_types=1);

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Content\HomepageService;
use App\Services\Seo\SchemaService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(private readonly HomepageService $home, private readonly SchemaService $schema) {}

    public function __invoke(): View
    {
        $data = $this->home->data();

        return view('pages.home', [
            ...$data,
            'faqSchema' => $data['faqs']->isNotEmpty() ? SchemaService::encode($this->schema->faqPage($data['faqs'])) : null,
        ]);
    }
}
