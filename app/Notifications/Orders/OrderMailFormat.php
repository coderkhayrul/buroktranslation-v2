<?php

declare(strict_types=1);

namespace App\Notifications\Orders;

use App\Models\Linguist;
use Carbon\CarbonInterface;

/** Formatting shared by order emails and texts. */
final class OrderMailFormat
{
    public static function date(?CarbonInterface $at): ?string
    {
        return $at?->copy()->timezone((string) config('app.display_timezone', 'UTC'))->format('D, M j, g:i A T');
    }

    /** "Elena M." — customers never see a linguist's full name or email. */
    public static function linguistName(Linguist $linguist): string
    {
        return trim($linguist->first_name.' '.mb_substr((string) $linguist->last_name, 0, 1).($linguist->last_name ? '.' : ''));
    }
}
