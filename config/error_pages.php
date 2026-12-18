<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Error pages: built-in content
|--------------------------------------------------------------------------
| Shown when an admin has not customised a page (Settings -> Error pages), has
| switched it off, or when the database can't be reached. Keep this file free
| of anything that needs a database, so an error page can always be rendered.
*/

return [

    // Admin content and contact details are copied here for error pages. The file store keeps working while the
    // database is down; with several web servers use a shared store (e.g. redis) so edits reach all of them.
    'cache_store' => env('ERROR_PAGES_CACHE_STORE', 'file'),

    'cache_key' => 'error_pages.v1',

    'pages' => [
        401 => [
            'badge' => 'Sign in required',
            'title' => 'Please sign in to see this page',
            'message' => 'This page is only for signed-in customers. Sign in with your email and password, then open the page again.',
            'primary_label' => 'Sign in',
            'primary_url' => '/login',
            'secondary_label' => 'Back to home',
            'secondary_url' => '/',
            'show_support' => false,
            'icon' => 'fa-user-lock',
        ],
        403 => [
            'badge' => 'Access denied',
            'title' => "You don't have access to this page",
            'message' => "Your account isn't allowed to open this page. If you think it should be, contact our support team and we'll check it.",
            'primary_label' => 'Back to home',
            'primary_url' => '/',
            'secondary_label' => 'Contact support',
            'secondary_url' => '/contact',
            'show_support' => true,
            'icon' => 'fa-shield-halved',
        ],
        404 => [
            'badge' => 'Page not found',
            'title' => "We couldn't find that page",
            'message' => 'The link may be old or the address mistyped. Go back to the homepage, or start your translation order now.',
            'primary_label' => 'Back to home',
            'primary_url' => '/',
            'secondary_label' => 'Order now',
            'secondary_url' => '/order',
            'show_support' => false,
            'icon' => 'fa-magnifying-glass',
        ],
        500 => [
            'badge' => 'Server error',
            'title' => 'Something went wrong on our side',
            'message' => "We couldn't load this page. Please try again in a few minutes. If it keeps happening, contact us and we'll help you finish what you were doing.",
            'primary_label' => 'Back to home',
            'primary_url' => '/',
            'secondary_label' => 'Contact support',
            'secondary_url' => '/contact',
            'show_support' => true,
            'icon' => 'fa-triangle-exclamation',
        ],
        503 => [
            'badge' => 'Maintenance',
            'title' => "We'll be back shortly",
            'message' => "We're updating our website. Please try again in a few minutes. You can still reach us by phone or email.",
            'primary_label' => 'Try again',
            'primary_url' => '/',
            'secondary_label' => null,
            'secondary_url' => null,
            'show_support' => true,
            'icon' => 'fa-screwdriver-wrench',
        ],
    ],

    // Font Awesome icons offered in the admin panel.
    'icons' => [
        'fa-user-lock' => 'Locked account',
        'fa-shield-halved' => 'Shield',
        'fa-ban' => 'No entry',
        'fa-magnifying-glass' => 'Search',
        'fa-signs-post' => 'Signpost',
        'fa-file-circle-question' => 'Missing document',
        'fa-language' => 'Languages',
        'fa-triangle-exclamation' => 'Warning',
        'fa-plug-circle-xmark' => 'Disconnected',
        'fa-screwdriver-wrench' => 'Tools',
        'fa-clock' => 'Clock',
        'fa-headset' => 'Support',
    ],
];
