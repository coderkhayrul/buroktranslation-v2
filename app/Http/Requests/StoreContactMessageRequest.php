<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The public contact form. "website" is a honeypot that people never fill in.
 * The contact page sends a topic (and an order number / company for those topics) instead of a subject.
 */
class StoreContactMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
    }

    /** Contact page topics => the subject they become. */
    public const TOPICS = [
        'quote' => 'Quote for a new translation',
        'order' => 'Question about an order',
        'business' => 'Business account',
        'translator' => 'Working as a translator',
        'other' => 'General question',
    ];

    public function rules(): array
    {
        return [
            'topic' => ['nullable', 'string', 'in:'.implode(',', array_keys(self::TOPICS))],
            'order_number' => ['nullable', 'required_if:topic,order', 'string', 'max:40'],
            'company' => ['nullable', 'string', 'max:150'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:191'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[\d\s()+.\-]{6,40}$/'],
            'subject' => ['required_without:topic', 'nullable', 'string', 'max:200'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'website' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'website.prohibited' => 'Your message could not be sent.',
            'order_number.required_if' => "Enter your order number. It's in your confirmation email.",
            'message.min' => 'Write a short message, at least 10 characters.',
        ];
    }

    /** @return array{name: string, email: string, phone: ?string, subject: string, message: string} */
    public function messageData(): array
    {
        return [
            'name' => trim((string) $this->validated('name')),
            'email' => (string) $this->validated('email'),
            'phone' => filled($this->validated('phone')) ? trim((string) $this->validated('phone')) : null,
            'subject' => $this->subject(),
            'message' => $this->body(),
        ];
    }

    private function subject(): string
    {
        if (filled($this->validated('subject'))) {
            return trim((string) $this->validated('subject'));
        }

        $topic = self::TOPICS[(string) $this->validated('topic')] ?? self::TOPICS['other'];

        return $this->validated('topic') === 'order' ? $topic.' '.trim((string) $this->validated('order_number')) : $topic;
    }

    /** The message, with the company first for business enquiries. */
    private function body(): string
    {
        $message = trim((string) $this->validated('message'));
        $company = trim((string) $this->validated('company'));

        return $this->validated('topic') === 'business' && $company !== '' ? 'Company: '.$company."\n\n".$message : $message;
    }
}
