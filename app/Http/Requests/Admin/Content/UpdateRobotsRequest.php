<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use App\Enums\AdminPermission;
use Illuminate\Foundation\Http\FormRequest;

/** robots.txt directives: one directive per line, known fields only. */
class UpdateRobotsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can(AdminPermission::ContentManage->value);
    }

    public function rules(): array
    {
        return [
            'robots_txt' => ['nullable', 'string', 'max:5000', function (string $attribute, mixed $value, \Closure $fail): void {
                foreach (preg_split('/\R/', (string) $value) ?: [] as $n => $line) {
                    $line = trim($line);
                    if ($line === '' || str_starts_with($line, '#')) {
                        continue;
                    }
                    if (! preg_match('/^(user-agent|allow|disallow|sitemap|crawl-delay|host|clean-param)\s*:\s*\S*.*$/i', $line)) {
                        $fail('Line '.($n + 1).' is not a robots.txt directive (User-agent, Allow, Disallow, Sitemap, Crawl-delay).');

                        return;
                    }
                }
            }],
        ];
    }

    public function robotsTxt(): ?string
    {
        $value = trim(str_replace("\r\n", "\n", (string) $this->validated('robots_txt')));

        return $value === '' ? null : $value;
    }
}
