<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;

/**
 * One random ID per request, shown on the 500/503 pages and written next to the exception in the log,
 * so support can find the log entry from what a visitor reads out. It carries no other information.
 */
final class IncidentReference
{
    private const ATTRIBUTE = 'incident_reference';

    /** The request's reference; created on first use. */
    public static function for(Request $request): string
    {
        $reference = $request->attributes->get(self::ATTRIBUTE);

        if (! is_string($reference)) {
            $reference = 'BT-'.strtoupper(bin2hex(random_bytes(5)));
            $request->attributes->set(self::ATTRIBUTE, $reference);
        }

        return $reference;
    }

    /** True once the reference exists, i.e. an exception of this request was logged with it. */
    public static function exists(Request $request): bool
    {
        return $request->attributes->has(self::ATTRIBUTE);
    }
}
