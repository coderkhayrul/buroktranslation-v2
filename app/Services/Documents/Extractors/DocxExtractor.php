<?php

declare(strict_types=1);

namespace App\Services\Documents\Extractors;

use App\Services\Documents\DocumentAnalysisException;
use App\Services\Documents\ExtractedDocument;
use App\Services\Documents\Readers\ZipReader;
use App\Services\Documents\ReadLimits;
use XMLReader;

/** Word 2007+ (.docx): body, headers, footers, footnotes and endnotes. */
final class DocxExtractor implements TextExtractor
{
    private const MAIN = 'word/document.xml';
    private const EXTRA_PARTS = '#^word/(header\d*|footer\d*|footnotes|endnotes)\.xml$#';
    private const W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    private const MC = 'http://schemas.openxmlformats.org/markup-compatibility/2006';

    public function extract(string $path, ReadLimits $limits): ExtractedDocument
    {
        $zip = new ZipReader((string) file_get_contents($path), $limits);

        if (! $zip->has(self::MAIN)) {
            throw new DocumentAnalysisException('This is not a valid Word (.docx) file.');
        }

        $text = $this->text((string) $zip->read(self::MAIN), $limits);

        foreach ($zip->names() as $name) {
            if (preg_match(self::EXTRA_PARTS, $name) === 1) {
                $text .= "\n".$this->text((string) $zip->read($name), $limits);
            }
        }

        return new ExtractedDocument($this->storedPageCount($zip), $text);
    }

    private function text(string $xml, ReadLimits $limits): string
    {
        $reader = new XMLReader;

        // No network access and no entity substitution (prevents XXE).
        if (! $reader->XML($xml, 'UTF-8', LIBXML_NONET | LIBXML_COMPACT)) {
            throw new DocumentAnalysisException('The Word file is damaged.');
        }

        $out = '';
        $read = @$reader->read();

        while ($read) {
            if ($reader->nodeType === XMLReader::ELEMENT) {
                if ($reader->namespaceURI === self::MC && $reader->localName === 'Fallback') {
                    $read = @$reader->next(); // same content as mc:Choice; counting both would double it

                    continue;
                }

                if ($reader->namespaceURI === self::W) {
                    $out .= match ($reader->localName) {
                        't' => $reader->readString(),
                        'tab' => "\t",
                        'br', 'cr' => "\n",
                        default => '',
                    };
                }
            } elseif ($reader->nodeType === XMLReader::END_ELEMENT && $reader->namespaceURI === self::W && in_array($reader->localName, ['p', 'tc'], true)) {
                $out .= "\n";
            }

            if (strlen($out) % 4096 === 0) {
                $limits->checkTime();
            }

            $read = @$reader->read();
        }

        $reader->close();

        return $out;
    }

    /** Word saves the page count it last laid out in docProps/app.xml. */
    private function storedPageCount(ZipReader $zip): ?int
    {
        $app = $zip->read('docProps/app.xml');

        if ($app !== null && preg_match('#<(?:\w+:)?Pages>\s*(\d{1,6})\s*</#', $app, $m) === 1 && (int) $m[1] > 0) {
            return (int) $m[1];
        }

        return null;
    }
}
