<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ErrorPage;
use App\Services\Content\ErrorPageService;
use Illuminate\Database\Seeder;

/** Adds or refreshes the built-in error pages; never overwrites a page an admin has edited. */
class ErrorPageSeeder extends Seeder
{
    public function run(ErrorPageService $errorPages): void
    {
        $edited = ErrorPage::query()->whereNotNull('updated_by')->pluck('code')->all();

        foreach (array_diff(ErrorPageService::codes(), $edited) as $code) {
            ErrorPage::query()->updateOrCreate(['code' => $code], ErrorPageService::defaults($code));
        }

        $errorPages->flush();
    }
}
