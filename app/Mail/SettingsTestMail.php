<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Sent straight away (not queued) so the admin sees whether the mail settings work. */
class SettingsTestMail extends Mailable
{
    public function __construct(
        public readonly string $siteName,
        public readonly string $driver,
        public readonly string $sentBy,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Test email from {$this->siteName}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.settings-test');
    }
}
