<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Feature switches
|--------------------------------------------------------------------------
| Business accounts (company teams, invitations, business rates, Net-30
| monthly invoices and the admin Business accounts screens) are switched
| off until they are delivered. Set FEATURE_BUSINESS_ACCOUNTS=true in .env
| and run `php artisan optimize:clear` to bring them back.
*/

return [

    'business_accounts' => (bool) env('FEATURE_BUSINESS_ACCOUNTS', false),

];
