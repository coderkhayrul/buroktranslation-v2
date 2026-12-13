<?php

declare(strict_types=1);

namespace App\Services\Documents\Extractors;

use Illuminate\Support\Facades\Process;

/**
 * Runs an optional command-line tool configured by the site owner.
 * The command is an argument array (no shell, so nothing is interpreted), the program
 * comes only from config, and the only file argument is our own random temporary path.
 */
final class ExternalTool
{
    public static function configured(string $tool): ?string
    {
        $binary = config("documents.tools.$tool");

        return is_string($binary) && $binary !== '' && is_file($binary) ? $binary : null;
    }

    /** @param list<string> $arguments */
    public static function run(string $binary, array $arguments): ?string
    {
        $result = Process::timeout((int) config('documents.tools.timeout', 30))->run([$binary, ...$arguments]);

        return $result->successful() ? $result->output() : null;
    }
}
