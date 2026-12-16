<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| System settings: defaults and credential keys
|--------------------------------------------------------------------------
| Admins edit these under System -> Settings. Values saved there override the
| defaults below. Keys listed under `secrets` are stored encrypted, never shown
| back in a form, and never written to the activity log.
| Money is stored as a decimal string in USD (e.g. "22.00").
*/

return [

    'cache_key' => 'settings.all.v1',

    'defaults' => [

        'general' => [
            'site_name' => env('APP_NAME', 'Burok Translation'),
            'tagline' => 'Certified Document Translation Services',
            'logo' => null,
            'logo_light' => null,
            'favicon' => null,
            'support_phone' => '+1 (800) 555-0199',
            'support_email' => 'support@buroktranslation.com',
            'support_hours' => 'Support open 24/7',
            'office_address' => '350 Fifth Avenue, Suite 4100, New York, NY',
            'social_facebook' => null,
            'social_linkedin' => null,
            'social_x' => null,
            'social_instagram' => null,
            'footer_copyright' => 'Burok Translation. All rights reserved.',
        ],

        // Homepage hero (Settings -> Homepage). A blank text falls back to the value here.
        // :price is the certified page rate and :languages the active language count ("80").
        'homepage' => [
            'hero_badge' => null,
            'hero_title' => "Certified translations, accepted wherever you're headed.",
            'hero_highlight' => null,
            'hero_lead' => 'Official translations of birth certificates, diplomas, bank statements and legal papers in :languages+ languages. Accepted by USCIS, universities and courts, and delivered in as little as 24 hours.',
            'cta_primary_label' => 'Start your order',
            'cta_primary_url' => '/order',
            'cta_secondary_label' => 'Get a free quote',
            'cta_secondary_url' => '#quote',
            'rating_enabled' => true,              // average of approved reviews; hidden while there are none
            'rating_label' => 'verified reviews',
            'point_1' => 'From :price per page',
            'point_2' => '100% USCIS acceptance',
            'point_3' => 'Free revisions',
            'trust_1_icon' => 'fa-award',
            'trust_1_title' => 'ATA member',
            'trust_1_text' => 'Since 2014',
            'trust_2_icon' => 'fa-shield-halved',
            'trust_2_title' => 'Acceptance',
            'trust_2_text' => 'guarantee',
            'trust_3_icon' => 'fa-lock',
            'trust_3_title' => 'Encrypted',
            'trust_3_text' => '& confidential',
            'trust_4_icon' => 'fa-headset',
            'trust_4_title' => 'Human support',
            'trust_4_text' => '24 hours a day',
            'hero_image' => null,                  // replaces the animated document visual when set
            'hero_image_alt' => null,
        ],

        'pricing' => [
            'certified_page_rate' => '22.00',
            'standard_word_rate' => '0.08',
            'standard_minimum' => '25.00',
            'rush_surcharge_percent' => 50,
            'notarization_fee' => '19.95',
            'apostille_fee' => '89.00',
            'printed_copy_shipping_fee' => '14.95', // priority mail
            'shipping_overnight_fee' => '39.95',
            'shipping_international_fee' => '59.95',
        ],

        'mail' => [
            'mailer' => env('MAIL_MAILER', 'log'),
            'host' => env('MAIL_HOST', '127.0.0.1'),
            'port' => (int) env('MAIL_PORT', 2525),
            'encryption' => 'tls',
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'from_address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
            'from_name' => env('MAIL_FROM_NAME', env('APP_NAME', 'Burok Translation')),
            'ses_key' => env('AWS_ACCESS_KEY_ID'),
            'ses_secret' => env('AWS_SECRET_ACCESS_KEY'),
            'ses_region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
            'mailgun_domain' => null,
            'mailgun_secret' => null,
            'mailgun_endpoint' => 'api.mailgun.net',
            'postmark_token' => env('POSTMARK_API_KEY'),
        ],

        'sms' => [
            'enabled' => false,
            'driver' => 'twilio',
            'api_key' => null,
            'api_secret' => null,
            'sender_id' => null,
            'custom_url' => null,
            'custom_method' => 'POST',
            'custom_auth' => 'bearer',
            'custom_to_param' => 'to',
            'custom_message_param' => 'message',
            'custom_sender_param' => 'from',
            'event_order_placed' => true,
            'event_order_delivered' => true,
            'event_linguist_assigned' => true,
        ],

        'tracking' => [
            'meta_pixel_enabled' => (bool) env('META_PIXEL_ID'),
            'meta_pixel_id' => env('META_PIXEL_ID'),
            'ga4_enabled' => (bool) env('GOOGLE_ANALYTICS_ID'),
            'ga4_id' => env('GOOGLE_ANALYTICS_ID'),
            'gtm_enabled' => (bool) env('GOOGLE_TAG_MANAGER_ID'),
            'gtm_id' => env('GOOGLE_TAG_MANAGER_ID'),
            'clarity_enabled' => false,
            'clarity_id' => null,
        ],

        'seo' => [
            'meta_title' => 'Burok Translation | Certified Document Translation Services',
            'meta_description' => 'Burok Translation provides certified and professional document translation in 70+ languages. Accepted by USCIS, universities and courts. Delivered in as little as 24 hours.',
            'og_image' => null,
            'robots' => 'index, follow',
            // robots.txt body (empty: block /admin, /account, /linguist). A Sitemap line is added when missing.
            'robots_txt' => null,
        ],

        // Payment gateways: each has its own on/off switch, a sandbox/live mode and
        // separate credentials per mode, so switching mode never needs keys re-typed.
        'payments' => [
            'stripe_enabled' => false,
            'stripe_mode' => 'sandbox',
            'stripe_sandbox_publishable_key' => null,
            'stripe_sandbox_secret_key' => null,
            'stripe_sandbox_webhook_secret' => null,
            'stripe_live_publishable_key' => null,
            'stripe_live_secret_key' => null,
            'stripe_live_webhook_secret' => null,

            'paypal_enabled' => false,
            'paypal_mode' => 'sandbox',
            'paypal_sandbox_client_id' => null,
            'paypal_sandbox_client_secret' => null,
            'paypal_sandbox_webhook_id' => null,
            'paypal_live_client_id' => null,
            'paypal_live_client_secret' => null,
            'paypal_live_webhook_id' => null,

            'bank_enabled' => false,
            'bank_account_name' => null,
            'bank_name' => null,
            'bank_account_number' => null,
            'bank_routing_number' => null,
            'bank_swift' => null,
            'bank_iban' => null,
            'bank_instructions' => null,
            'bank_payment_days' => 7,
        ],

        'notifications' => [
            'admin_recipients' => null,
            'order_placed_customer_email' => true,
            'order_placed_admin_email' => true,
            'order_delivered_customer_email' => true,
            'order_delivered_admin_email' => false,
            'linguist_assigned_customer_email' => false,
            'linguist_assigned_admin_email' => false,
            'linguist_assigned_linguist_email' => true,
        ],
    ],

    'secrets' => [
        'mail' => ['password', 'ses_secret', 'mailgun_secret', 'postmark_token'],
        'sms' => ['api_key', 'api_secret'],
        'payments' => [
            'stripe_sandbox_secret_key', 'stripe_sandbox_webhook_secret', 'stripe_live_secret_key', 'stripe_live_webhook_secret',
            'paypal_sandbox_client_secret', 'paypal_live_client_secret',
        ],
    ],

    // Uploaded images (stored on the public disk under settings/).
    'images' => [
        'general' => ['logo', 'logo_light', 'favicon'],
        'homepage' => ['hero_image'],
        'seo' => ['og_image'],
    ],
];
