<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Services\Content\ErrorPageService;
use Illuminate\View\View;
use Throwable;

/** Gives the error views $errorPage. Nothing may escape from here: an exception would replace the error page. */
class ErrorPageComposer
{
    /** @return list<string> "errors::404" is the name Laravel's exception handler uses, "errors.404" the plain view */
    public static function views(): array
    {
        return array_merge(...array_map(fn (int $code): array => ["errors::$code", "errors.$code"], ErrorPageService::codes()));
    }

    public function compose(View $view): void
    {
        $code = (int) substr($view->name(), -3);

        try {
            // Resolved here, not in the constructor, so a broken cache or database service is caught too.
            $page = app(ErrorPageService::class)->forVisitor($code, $view->getData()['exception'] ?? null, request());
        } catch (Throwable) {
            $page = ErrorPageService::fallback($code);
        }

        $view->with('errorPage', $page);
    }
}
