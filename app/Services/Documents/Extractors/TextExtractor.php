<?php

declare(strict_types=1);

namespace App\Services\Documents\Extractors;

use App\Services\Documents\ExtractedDocument;
use App\Services\Documents\ReadLimits;

interface TextExtractor
{
    /** @param string $path a server-generated temporary path, never a client file name */
    public function extract(string $path, ReadLimits $limits): ExtractedDocument;
}
