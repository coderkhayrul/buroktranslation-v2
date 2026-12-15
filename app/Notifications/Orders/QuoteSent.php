<?php

declare(strict_types=1);

namespace App\Notifications\Orders;

use App\Models\Quote;
use App\Services\Mail\EmailTemplateService;
use App\Services\Pricing\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The customer's private link to review, accept and pay a quote (template "quote.sent"). Sent on demand to the quote's email. */
class QuoteSent extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param string $url the private link; the token in it is stored only as a hash */
    public function __construct(private readonly Quote $quote, #[\SensitiveParameter] private readonly string $url) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = [
            'name' => $this->quote->customer_name,
            'reference' => $this->quote->reference,
            'quote_total' => Money::display($this->quote->total_cents),
            'valid_until' => $this->quote->valid_until->format('M j, Y'),
        ];

        return app(EmailTemplateService::class)->mailMessage('quote.sent', $data, $this->url)
            ?? (new MailMessage)->subject("Your quote {$data['reference']}")
                ->line("Your price is {$data['quote_total']}, valid until {$data['valid_until']}.")
                ->action('Review and accept', $this->url);
    }
}
