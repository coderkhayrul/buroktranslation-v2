<?php

declare(strict_types=1);

namespace App\Services\Documents\Extractors;

use App\Services\Documents\DocumentAnalysisException;
use App\Services\Documents\ExtractedDocument;
use App\Services\Documents\ReadLimits;

/**
 * PDF page count and text.
 *
 * Uses pdftotext when configured (most accurate). Otherwise a built-in reader:
 * pages from the page tree, text from the text operators of each content stream.
 * Text in fonts without a readable encoding is counted as glyphs (an estimate).
 */
final class PdfExtractor implements TextExtractor
{
    public function extract(string $path, ReadLimits $limits): ExtractedDocument
    {
        $bytes = (string) file_get_contents($path);

        if (! str_contains(substr($bytes, 0, 1024), '%PDF-')) {
            throw new DocumentAnalysisException('This is not a valid PDF file.');
        }

        return $this->withPdftotext($path) ?? $this->builtIn($bytes, $limits);
    }

    private function withPdftotext(string $path): ?ExtractedDocument
    {
        $binary = ExternalTool::configured('pdftotext');
        $text = $binary === null ? null : ExternalTool::run($binary, ['-enc', 'UTF-8', '-q', $path, '-']);

        if ($text === null) {
            return null;
        }

        // pdftotext ends every page with a form feed.
        return new ExtractedDocument(max(1, substr_count($text, "\f")), str_replace("\f", "\n", $text));
    }

    private function builtIn(string $bytes, ReadLimits $limits): ExtractedDocument
    {
        $objects = $bytes;  // dictionaries to search for the page tree (plus decompressed object streams)
        $text = '';
        $glyphs = 0;

        foreach ($this->streams($bytes, $limits) as [$dictionary, $data]) {
            if (preg_match('#/Type\s*/ObjStm\b#', $dictionary) === 1) {
                $objects .= "\n".$data;
            } elseif (str_contains($data, 'BT') && preg_match('#T[jJ*]|[\'"]#', $data) === 1) {
                [$streamText, $streamGlyphs] = $this->contentText($data, $limits);
                $text .= $streamText."\n";
                $glyphs += $streamGlyphs;
            }
        }

        $pages = $this->pageCount($objects, $limits);
        $encrypted = preg_match('#/Encrypt\s*(\d+\s+\d+\s+R|<<)#', $bytes) === 1;

        $note = match (true) {
            $encrypted => 'This PDF is protected, so its words could not be counted. Please check the word count.',
            $glyphs > 0 => 'Some text in this PDF uses embedded fonts, so the word count is approximate.',
            default => null,
        };

        return new ExtractedDocument($pages, $text, $glyphs, $note);
    }

    /**
     * Each stream's dictionary and decoded data. Only unfiltered and Flate streams are decoded;
     * images, fonts and other binary streams are skipped.
     *
     * @return iterable<array{0: string, 1: string}>
     */
    private function streams(string $bytes, ReadLimits $limits): iterable
    {
        $offset = 0;

        while (($at = strpos($bytes, 'stream', $offset)) !== false) {
            $offset = $at + 6;

            if ($at >= 3 && substr($bytes, $at - 3, 3) === 'end') {
                continue; // "endstream"
            }

            $start = $at + 6 + match (true) {
                substr($bytes, $at + 6, 2) === "\r\n" => 2,
                in_array($bytes[$at + 6] ?? '', ["\n", "\r"], true) => 1,
                default => -1,
            };

            if ($start < $at + 6) {
                continue; // the word "stream" inside other data
            }

            $dictStart = strrpos(substr($bytes, max(0, $at - 4096), min($at, 4096)), 'obj');
            $dictionary = $dictStart === false ? '' : substr($bytes, max(0, $at - 4096) + $dictStart, $at - (max(0, $at - 4096) + $dictStart));

            // Trust a direct /Length only when "endstream" really follows it.
            $end = preg_match('#/Length\s+(\d+)(?!\s+\d+\s+R)#', $dictionary, $m) === 1 && str_contains(substr($bytes, $start + (int) $m[1], 30), 'endstream')
                ? $start + (int) $m[1]
                : strpos($bytes, 'endstream', $start);

            if ($end === false) {
                break;
            }

            $offset = $end;

            if (preg_match('#/Subtype\s*/Image|/Length[123]\b|/Type\s*/(XRef|Metadata|EmbeddedFile)|/FontFile#', $dictionary) === 1) {
                continue;
            }

            $raw = substr($bytes, $start, $end - $start);
            $filters = preg_match('#/Filter\s*(\[[^\]]*\]|/\w+)#', $dictionary, $f) === 1 ? $f[1] : '';

            if ($filters === '') {
                $limits->consume(strlen($raw));
                yield [$dictionary, $raw];
            } elseif (preg_match('#^\[?\s*/(FlateDecode|Fl)\s*\]?$#', $filters) === 1 && ! str_contains($dictionary, '/Predictor')) {
                $data = $limits->inflate($raw, true);

                if ($data !== null) {
                    yield [$dictionary, $data];
                }
            }
        }
    }

    /** The root /Pages node's /Count; falls back to counting /Type /Page objects. */
    private function pageCount(string $objects, ReadLimits $limits): int
    {
        $best = 0;
        $offset = 0;

        while (preg_match('#/Type\s*/Pages\b#', $objects, $m, PREG_OFFSET_CAPTURE, $offset) === 1) {
            $at = (int) $m[0][1];
            $offset = $at + 6;
            $dictionary = $this->enclosingDictionary($objects, $at);

            if (preg_match('#/Count\s+(\d{1,7})#', $dictionary, $count) === 1) {
                $best = max($best, (int) $count[1]);
            }

            $limits->checkTime();
        }

        if ($best === 0 || $best > $limits->maxPages) {
            $best = (int) preg_match_all('#/Type\s*/Page(?![A-Za-z])#', $objects);
        }

        if ($best === 0) {
            throw new DocumentAnalysisException('This PDF could not be read. Enter the page count yourself.');
        }

        return min($best, $limits->maxPages);
    }

    /** The innermost << ... >> around $at (searching at most 16 KB each way). */
    private function enclosingDictionary(string $s, int $at): string
    {
        $depth = 0;
        $start = null;

        for ($i = $at; $i > max(0, $at - 16384); $i--) {
            $pair = substr($s, $i - 1, 2);

            if ($pair === '>>') {
                $depth++;
                $i--;
            } elseif ($pair === '<<') {
                if ($depth === 0) {
                    $start = $i - 1;
                    break;
                }

                $depth--;
                $i--;
            }
        }

        if ($start === null) {
            return '';
        }

        $depth = 0;

        for ($i = $start, $max = min(strlen($s), $start + 32768); $i < $max - 1; $i++) {
            $pair = substr($s, $i, 2);

            if ($pair === '<<') {
                $depth++;
                $i++;
            } elseif ($pair === '>>') {
                if (--$depth === 0) {
                    return substr($s, $start, $i + 2 - $start);
                }

                $i++;
            }
        }

        return substr($s, $start, $at - $start + 200);
    }

    /**
     * Text shown by Tj, TJ, ' and " in one content stream.
     *
     * @return array{0: string, 1: int} readable text, and glyphs that could not be decoded
     */
    private function contentText(string $data, ReadLimits $limits): array
    {
        $length = strlen($data);
        $text = '';
        $glyphs = 0;
        $operands = [];
        $array = null; // TJ array being collected
        $steps = 0;

        for ($i = 0; $i < $length; $i++) {
            $c = $data[$i];

            if ($c === '(') {
                [$value, $i] = $this->literalString($data, $i);
                $array === null ? $operands[] = $value : $array[] = $value;
            } elseif ($c === '<' && ($data[$i + 1] ?? '') !== '<') {
                $close = strpos($data, '>', $i) ?: $length;
                $hex = preg_replace('/[^0-9A-Fa-f]/', '', substr($data, $i + 1, $close - $i - 1));
                $value = (string) hex2bin(strlen($hex) % 2 === 1 ? $hex.'0' : $hex);
                $array === null ? $operands[] = $value : $array[] = $value;
                $i = $close;
            } elseif ($c === '[') {
                $array = [];
            } elseif ($c === ']') {
                $operands[] = $array ?? [];
                $array = null;
            } elseif ($c === '%') {
                $i = strcspn($data, "\r\n", $i) + $i;
            } elseif (ctype_alpha($c) || $c === '\'' || $c === '"' || $c === '*') {
                $word = $c === '\'' || $c === '"' ? $c : substr($data, $i, strspn($data, 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz*', $i));
                $i += strlen($word) - 1;

                if ($word === 'BI') { // inline image: skip its binary data
                    $i = (strpos($data, 'EI', $i) ?: $length) + 1;
                } elseif ($word === 'Tj' || $word === '\'' || $word === '"') {
                    $this->show(end($operands) ?: '', $text, $glyphs);
                } elseif ($word === 'TJ') {
                    foreach ((array) (end($operands) ?: []) as $part) {
                        if (is_string($part)) {
                            $this->show($part, $text, $glyphs);
                        } elseif ($part < -200) {
                            $text .= ' '; // a large gap between words
                        }
                    }
                } elseif (in_array($word, ['Td', 'TD', 'T*', 'Tm', 'ET', 'BT'], true)) {
                    $text .= "\n";
                }

                if ($array === null) {
                    $operands = [];
                }
            } elseif ($array !== null && ($c === '-' || $c === '.' || ctype_digit($c))) {
                $number = substr($data, $i, strspn($data, '-+.0123456789', $i));
                $array[] = (float) $number;
                $i += strlen($number) - 1;
            }

            if ((++$steps & 0xFFFF) === 0) {
                $limits->checkTime();
            }
        }

        return [$text, $glyphs];
    }

    /** Add a shown string: readable 8-bit text, or a glyph count when the font encoding is unknown. */
    private function show(string $value, string &$text, int &$glyphs): void
    {
        if ($value === '') {
            return;
        }

        $zeros = substr_count($value, "\0");
        $printable = strlen($value) - (int) preg_match_all('/[\x00-\x08\x0E-\x1F\x7F]/', $value);

        if ($zeros === 0 && $printable / strlen($value) >= 0.9) {
            $text .= mb_convert_encoding($value, 'UTF-8', 'Windows-1252');

            return;
        }

        $glyphs += $this->isTwoByte($value) ? intdiv(strlen($value), 2) : strlen($value);
    }

    /**
     * Two-byte glyph codes (Identity-H fonts): even length and every high byte small,
     * because glyph numbers rarely go past 0x2FFF. Otherwise a one-byte custom encoding.
     */
    private function isTwoByte(string $value): bool
    {
        if (strlen($value) % 2 !== 0) {
            return false;
        }

        for ($i = 0, $n = strlen($value); $i < $n; $i += 2) {
            if (ord($value[$i]) >= 0x30) {
                return false;
            }
        }

        return true;
    }

    /** @return array{0: string, 1: int} decoded string and the index of its closing parenthesis */
    private function literalString(string $data, int $open): array
    {
        $out = '';
        $depth = 1;
        $length = strlen($data);
        $escapes = ['n' => "\n", 'r' => "\r", 't' => "\t", 'b' => "\x08", 'f' => "\x0C", '(' => '(', ')' => ')', '\\' => '\\'];

        for ($i = $open + 1; $i < $length; $i++) {
            $c = $data[$i];

            if ($c === '\\') {
                $next = $data[$i + 1] ?? '';

                if (isset($escapes[$next])) {
                    $out .= $escapes[$next];
                    $i++;
                } elseif ($next >= '0' && $next <= '7') {
                    $octal = substr($data, $i + 1, strspn($data, '01234567', $i + 1, 3));
                    $out .= chr(octdec($octal) & 0xFF);
                    $i += strlen($octal);
                } elseif ($next === "\r" || $next === "\n") {
                    $i += substr($data, $i + 1, 2) === "\r\n" ? 2 : 1; // line continuation
                }
            } elseif ($c === '(') {
                $depth++;
                $out .= $c;
            } elseif ($c === ')') {
                if (--$depth === 0) {
                    return [$out, $i];
                }

                $out .= $c;
            } else {
                $out .= $c;
            }
        }

        return [$out, $length];
    }
}
