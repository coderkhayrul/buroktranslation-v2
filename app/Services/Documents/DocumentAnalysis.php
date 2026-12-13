<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Enums\DocumentFileKind;

/**
 * Estimated size of one uploaded file. These are estimates the customer (or an admin)
 * can correct before checkout; prices are always worked out from the confirmed figures.
 */
final readonly class DocumentAnalysis
{
    /** Words and characters were counted from the file's text. */
    public const BASIS_TEXT = 'text';

    /** No readable text: words come from pages × the average words per page. */
    public const BASIS_PAGE_AVERAGE = 'page_average';

    public function __construct(
        public DocumentFileKind $kind,
        public int $pages,
        public int $words,
        public int $characters,
        public string $basis,
        public ?string $note = null,
    ) {}
}
