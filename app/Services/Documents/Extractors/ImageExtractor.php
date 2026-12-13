<?php

declare(strict_types=1);

namespace App\Services\Documents\Extractors;

use App\Services\Documents\DocumentAnalysisException;
use App\Services\Documents\ExtractedDocument;
use App\Services\Documents\ReadLimits;

/** A photo or scan is one page. Words are read with OCR only when Tesseract is configured. */
final class ImageExtractor implements TextExtractor
{
    public function extract(string $path, ReadLimits $limits): ExtractedDocument
    {
        $size = @getimagesize($path);

        if ($size === false || ! in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            throw new DocumentAnalysisException('This image could not be read. Upload a JPG or PNG.');
        }

        $binary = ExternalTool::configured('tesseract');

        if ($binary === null) {
            return new ExtractedDocument(1, '', 0, 'Words in photos are not counted automatically. Please check the word count.');
        }

        $languages = (string) config('documents.tools.tesseract_languages', 'eng');
        $languages = preg_match('/^[a-z_]{3,20}(\+[a-z_]{3,20})*$/', $languages) === 1 ? $languages : 'eng';
        $text = ExternalTool::run($binary, [$path, 'stdout', '-l', $languages]);

        return new ExtractedDocument(1, $text ?? '', 0, $text === null ? 'The text in this image could not be read. Please check the word count.' : null);
    }
}
