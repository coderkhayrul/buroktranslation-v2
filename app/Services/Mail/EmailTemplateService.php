<?php

declare(strict_types=1);

namespace App\Services\Mail;

use App\Models\BusinessAccount;
use App\Enums\ActivityCategory;
use App\Models\Admin;
use App\Models\EmailTemplate;
use App\Services\ActivityLog\ActivityLogService;
use App\Services\Settings\SettingService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Log;
use Throwable;

class EmailTemplateService
{
    public function __construct(
        private readonly ActivityLogService $activity,
        private readonly SettingService $settings,
    ) {}

    /** @return LengthAwarePaginator<int, EmailTemplate> */
    public function paginate(): LengthAwarePaginator
    {
        return EmailTemplate::query()->with('editor:id,name')
            ->when(! BusinessAccount::enabled(), fn ($q) => $q->where('key', '!=', 'business.invitation')) // switched off: config/features.php
            ->orderBy('audience')->orderBy('name')->paginate(20);
    }

    /** @param array<string, mixed> $data */
    public function update(EmailTemplate $template, array $data, Admin $by): EmailTemplate
    {
        $template->fill([...$data, 'updated_by' => $by->getKey()]);
        $changed = array_keys($template->getDirty());
        $template->save();

        $this->activity->log(ActivityCategory::Admin, 'email_template.updated', sprintf('Edited the "%s" email template', $template->name), $template, ['changed' => array_values(array_diff($changed, ['updated_by']))], $by);

        return $template;
    }

    public function restoreDefault(EmailTemplate $template, Admin $by): EmailTemplate
    {
        $default = EmailTemplateDefaults::all()[$template->key] ?? null;

        if ($default === null) {
            return $template;
        }

        $template->fill([...$default, 'updated_by' => $by->getKey()])->save();
        $this->activity->log(ActivityCategory::Admin, 'email_template.restored', sprintf('Restored the default "%s" email template', $template->name), $template, [], $by);

        return $template;
    }

    /**
     * Build a notification email from an active template, or null to fall back to Laravel's default text.
     * Values are inserted as plain text; MailMessage escapes them when rendering.
     *
     * @param  array<string, scalar|null>  $data
     */
    public function mailMessage(string $key, array $data, ?string $actionUrl = null): ?MailMessage
    {
        try {
            $template = EmailTemplate::query()->where('key', $key)->where('is_active', true)->first();
        } catch (Throwable $e) {
            Log::warning('Email template lookup failed; using the default text.', ['key' => $key, 'error' => $e->getMessage()]);

            return null;
        }

        if ($template === null) {
            return null;
        }

        $fill = fn (?string $text): string => $this->fill((string) $text, $data);
        $message = (new MailMessage)->subject($fill($template->subject));

        if (filled($template->greeting)) {
            $message->greeting($fill($template->greeting));
        }

        foreach ($this->paragraphs($fill($template->body)) as $line) {
            $message->line($line);
        }

        if ($actionUrl !== null && filled($template->action_text)) {
            $message->action($fill($template->action_text), $actionUrl);
        }

        foreach ($this->paragraphs($fill($template->outro)) as $line) {
            $message->line($line);
        }

        return $message;
    }

    /** @param array<string, scalar|null> $data */
    public function fill(string $text, array $data): string
    {
        $data += [
            'site_name' => $this->settings->get('general.site_name'),
            'support_phone' => $this->settings->get('general.support_phone'),
            'support_email' => $this->settings->get('general.support_email'),
        ];

        $replace = [];
        foreach ($data as $key => $value) {
            $replace['{'.$key.'}'] = (string) $value;
        }

        return strtr($text, $replace);
    }

    /** @return list<string> */
    private function paragraphs(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R+/', $text) ?: []), 'strlen'));
    }
}
