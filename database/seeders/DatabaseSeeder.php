<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            SuperAdminSeeder::class,
            EmailTemplateSeeder::class,
            ErrorPageSeeder::class,
            LanguageSeeder::class,
            DocumentTypeSeeder::class,
            PromoCodeSeeder::class,
            HomepageContentSeeder::class,
            FaqSeeder::class,
            SolutionsContentSeeder::class,
        ]);

        // Demo blog posts and CMS pages, on developer machines only.
        if (app()->environment('local')) {
            $this->call([LocalDemoBlogsSeeder::class, LocalDemoPagesSeeder::class]);
        }
    }
}
