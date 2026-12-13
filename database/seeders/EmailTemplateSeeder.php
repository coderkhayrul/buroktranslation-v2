<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\EmailTemplate;
use App\Services\Mail\EmailTemplateDefaults;
use Illuminate\Database\Seeder;

/** Adds missing built-in templates; never overwrites templates an admin has edited. */
class EmailTemplateSeeder extends Seeder
{
    public function run(): void
    {
        foreach (EmailTemplateDefaults::all() as $key => $template) {
            EmailTemplate::query()->firstOrCreate(['key' => $key], $template);
        }
    }
}
