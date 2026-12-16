<?php

declare(strict_types=1);

namespace App\Services\Newsletter;

use App\Models\NewsletterSubscriber;

/** Newsletter sign-ups. Subscribing twice is harmless and answers the same way (no address probing). */
class NewsletterService
{
    public function subscribe(string $email, string $source, ?string $ip): NewsletterSubscriber
    {
        $subscriber = NewsletterSubscriber::query()->firstOrNew(['email' => mb_strtolower(trim($email))]);

        if (! $subscriber->exists || $subscriber->unsubscribed_at !== null) {
            $subscriber->fill(['source' => $source])->forceFill([
                'ip_address' => $ip,
                'subscribed_at' => now(),
                'unsubscribed_at' => null,
            ])->save();
        }

        return $subscriber;
    }
}
