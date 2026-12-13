<?php

declare(strict_types=1);

namespace App\Services\Documents;

/** What an extractor could read from one file. */
final readonly class ExtractedDocument
{
    /**
     * @param  ?int  $pages  page count stored in or derived from the file, null when unknown
     * @param  string  $text  readable text (may be empty for scans and photos)
     * @param  int  $unreadableGlyphs  glyphs seen but not decodable (e.g. PDF fonts without a text map)
     */
    public function __construct(
        public ?int $pages,
        public string $text = '',
        public int $unreadableGlyphs = 0,
        public ?string $note = null,
    ) {}
}
