<?php

declare(strict_types=1);

namespace App\Http\Requests\Orders;

use App\Enums\OrderPurpose;
use App\Enums\PaymentGateway;
use App\Enums\ServiceType;
use App\Enums\ShippingMethod;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Pricing\PricingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** The public order form. Prices are never taken from the request: the server prices the order. */
class PlaceOrderRequest extends FormRequest
{
    public const MAX_FILES = 10;

    public const MAX_PAGES_PER_FILE = 99;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'promo_code' => filled($this->input('promo_code')) ? mb_strtoupper(trim((string) $this->input('promo_code'))) : null,
        ]);
    }

    public function rules(): array
    {
        $types = (array) config('documents.types');
        $available = array_map(fn (PaymentGateway $g): string => $g->value, app(PaymentGatewayManager::class)->available());

        if ($this->user('web')?->businessAccount?->canOrderOnAccount() === true) {
            $available[] = self::ON_ACCOUNT;
        }
        $certified = $this->input('service') === ServiceType::Certified->value;
        $shipping = $this->boolean('printed_copy');

        return [
            'service' => ['required', Rule::enum(ServiceType::class)],
            'source_language_id' => ['required', 'integer', Rule::exists('languages', 'id')->where('is_active', true)],
            'target_language_id' => ['required', 'integer', 'different:source_language_id', Rule::exists('languages', 'id')->where('is_active', true)],
            'purpose' => ['required', Rule::enum(OrderPurpose::class)],

            'files' => ['required', 'array', 'min:1', 'max:'.self::MAX_FILES],
            'files.*' => ['required', 'file', 'max:'.config('documents.max_upload_kb'), 'extensions:'.implode(',', array_keys($types)), 'mimetypes:'.implode(',', array_unique(array_merge(...array_values($types))))],
            'pages' => [$certified ? 'required' : 'nullable', 'array'],
            'pages.*' => ['integer', 'between:1,'.self::MAX_PAGES_PER_FILE],
            'words' => [$certified ? 'nullable' : 'required', 'integer', 'between:1,'.PricingService::MAX_WORDS],

            'rush' => ['nullable', 'boolean'],
            'notarization' => ['nullable', 'boolean'],
            'apostille' => ['nullable', 'boolean'],
            'printed_copy' => ['nullable', 'boolean'],
            'shipping_method' => [$shipping ? 'required' : 'nullable', Rule::enum(ShippingMethod::class)],
            'ship_address' => [$shipping ? 'required' : 'nullable', 'string', 'max:255'],
            'ship_city' => [$shipping ? 'required' : 'nullable', 'string', 'max:120'],
            'ship_zip' => [$shipping ? 'required' : 'nullable', 'string', 'max:20'],
            'ship_country' => [$shipping ? 'required' : 'nullable', 'string', 'max:80'],

            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+().\s-]{6,30}$/'],
            'name_spelling' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'promo_code' => ['nullable', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/'],
            'payment' => ['required', Rule::in($available)],
            'terms' => ['accepted'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->input('service') !== ServiceType::Certified->value || $validator->errors()->hasAny(['files', 'files.*', 'pages', 'pages.*'])) {
                return;
            }

            $pages = (array) $this->input('pages', []);

            if (count($pages) !== count((array) $this->file('files', []))) {
                $validator->errors()->add('pages', 'Enter the number of pages for each file.');
            } elseif (array_sum(array_map('intval', $pages)) > PricingService::MAX_PAGES) {
                $validator->errors()->add('pages', 'For more than '.PricingService::MAX_PAGES.' pages, ask us for a custom quote.');
            }
        }];
    }

    public function messages(): array
    {
        $maxMb = intdiv((int) config('documents.max_upload_kb'), 1024);

        return [
            'source_language_id.required' => 'Choose the language your document is in.',
            'target_language_id.required' => 'Choose the language you need.',
            'target_language_id.different' => 'Choose two different languages.',
            'files.required' => 'Add at least one document.',
            'files.max' => 'Upload up to '.self::MAX_FILES.' files.',
            'files.*.max' => "Files can be up to {$maxMb} MB.",
            'files.*.uploaded' => "A file couldn't be uploaded. Files can be up to {$maxMb} MB.",
            'files.*.extensions' => 'Upload PDF, JPG, PNG or Word (.doc, .docx) files.',
            'files.*.mimetypes' => 'Upload PDF, JPG, PNG or Word (.doc, .docx) files.',
            'pages.*.between' => 'Each file can have 1 to '.self::MAX_PAGES_PER_FILE.' pages.',
            'words.required' => 'Enter the approximate word count.',
            'ship_address.required' => 'Enter the street address.',
            'ship_city.required' => 'Enter the city.',
            'ship_zip.required' => 'Enter the postal code.',
            'ship_country.required' => 'Enter the country.',
            'full_name.required' => 'Enter your full name.',
            'email.required' => 'Enter a valid email, like name@example.com.',
            'email.email' => 'Enter a valid email, like name@example.com.',
            'phone.regex' => 'Enter a valid phone number.',
            'promo_code.regex' => "That code isn't valid. Check the spelling and try again.",
            'payment.required' => 'Choose how you want to pay.',
            'payment.in' => 'This payment method is not available right now. Choose another.',
            'terms.accepted' => 'Please accept the terms to place your order.',
        ];
    }

    /** @return list<array{file: UploadedFile, pages: ?int}> */
    public function documents(): array
    {
        $certified = $this->validated('service') === ServiceType::Certified->value;
        $pages = array_values((array) $this->validated('pages', []));

        return array_values(array_map(
            fn (UploadedFile $file, int $i): array => ['file' => $file, 'pages' => $certified ? (int) $pages[$i] : null],
            array_values((array) $this->file('files', [])),
            array_keys(array_values((array) $this->file('files', []))),
        ));
    }

    /** Value of the "pay on monthly invoice" option (Net-30 business accounts). */
    public const ON_ACCOUNT = 'invoice';

    /** The chosen gateway, or null for a Net-30 order billed on the monthly invoice. */
    public function gateway(): ?PaymentGateway
    {
        return $this->validated('payment') === self::ON_ACCOUNT ? null : PaymentGateway::from($this->validated('payment'));
    }
}
