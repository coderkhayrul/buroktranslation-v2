<?php

declare(strict_types=1);

namespace App\Services\Documents\Extractors;

use App\Services\Documents\DocumentAnalysisException;
use App\Services\Documents\ExtractedDocument;
use App\Services\Documents\Readers\CompoundFileReader;
use App\Services\Documents\ReadLimits;

/**
 * Word 97-2003 (.doc): reads the text through the piece table, which is how Word stores it.
 * Counts the body, footnotes and headers/footers. Word 95 and older are not supported.
 */
final class DocExtractor implements TextExtractor
{
    private const FIB_MAGIC = 0xA5EC;
    private const MIN_NFIB = 0x00C1; // Word 97

    public function extract(string $path, ReadLimits $limits): ExtractedDocument
    {
        $cfb = new CompoundFileReader((string) file_get_contents($path), $limits);
        $word = $cfb->stream('WordDocument') ?? throw new DocumentAnalysisException('This is not a valid Word (.doc) file.');

        if (strlen($word) < 0x200) {
            throw new DocumentAnalysisException('The Word file is damaged.');
        }

        $base = unpack('vident/vnFib/vunused/vlid/vpnNext/vflags', substr($word, 0, 12));

        if ($base['ident'] !== self::FIB_MAGIC) {
            throw new DocumentAnalysisException('This is not a valid Word (.doc) file.');
        }

        if ($base['nFib'] < self::MIN_NFIB) {
            throw new DocumentAnalysisException('This Word file is too old to read online (Word 95 or earlier). Save it as .docx or PDF, or enter the page count yourself.');
        }

        if (($base['flags'] & 0x0100) !== 0) {
            throw new DocumentAnalysisException('This Word file is password-protected. Enter the page count yourself.');
        }

        // FIB: FibBase (32 bytes), then csw + fibRgW, cslw + fibRgLw, cbRgFcLcb + fibRgFcLcb.
        $csw = unpack('v', substr($word, 0x20, 2))[1];
        $rgLw = 0x22 + $csw * 2 + 2;
        $cslw = unpack('v', substr($word, $rgLw - 2, 2))[1];
        $rgFcLcb = $rgLw + $cslw * 4 + 2;

        $counts = unpack('VccpText/VccpFtn/VccpHdd', substr($word, $rgLw + 12, 12));
        $wanted = $counts['ccpText'] + $counts['ccpFtn'] + $counts['ccpHdd'];
        $clxAt = unpack('Vfc/Vlcb', substr($word, $rgFcLcb + 33 * 8, 8)); // fcClx / lcbClx

        $table = $cfb->stream(($base['flags'] & 0x0200) !== 0 ? '1Table' : '0Table')
            ?? throw new DocumentAnalysisException('The Word file is damaged.');

        $text = $this->pieceText($word, substr($table, $clxAt['fc'], $clxAt['lcb']), $wanted, $limits);

        return new ExtractedDocument($this->storedPageCount($cfb), $this->cleanWordText($text));
    }

    /** Walk the piece table (Clx -> Pcdt -> PlcPcd) and join the text pieces in order. */
    private function pieceText(string $word, string $clx, int $wanted, ReadLimits $limits): string
    {
        $pos = 0;

        while ($pos < strlen($clx) && $clx[$pos] === "\x01") { // skip Prc entries
            $pos += 3 + unpack('v', substr($clx, $pos + 1, 2))[1];
        }

        if (($clx[$pos] ?? '') !== "\x02") {
            throw new DocumentAnalysisException('The Word file is damaged.');
        }

        $plc = substr($clx, $pos + 5, unpack('V', substr($clx, $pos + 1, 4))[1]);
        $pieces = intdiv(strlen($plc) - 4, 12);

        if ($pieces < 1) {
            throw new DocumentAnalysisException('The Word file is damaged.');
        }

        $cps = array_values(unpack('V'.($pieces + 1), $plc));
        $out = '';
        $taken = 0;

        for ($i = 0; $i < $pieces && $taken < $wanted; $i++) {
            $limits->checkTime();
            $length = min($cps[$i + 1] - $cps[$i], $wanted - $taken);

            if ($length <= 0) {
                continue;
            }

            $fc = unpack('V', substr($plc, ($pieces + 1) * 4 + $i * 8 + 2, 4))[1];

            if (($fc & 0x40000000) !== 0) { // 8-bit text, stored at fc / 2
                $chunk = mb_convert_encoding(substr($word, intdiv($fc & 0x3FFFFFFF, 2), $length), 'UTF-8', 'Windows-1252');
            } else {
                $chunk = mb_convert_encoding(substr($word, $fc, $length * 2), 'UTF-8', 'UTF-16LE');
            }

            $limits->consume(strlen($chunk));
            $out .= $chunk;
            $taken += $length;
        }

        return $out;
    }

    /** Drop field instructions (between 0x13 and 0x14) and map Word's control characters. */
    private function cleanWordText(string $text): string
    {
        $out = '';
        $depth = 0;
        $inCode = [];

        foreach (mb_str_split($text) as $char) {
            if ($char === "\x13") {
                $inCode[++$depth] = true;
            } elseif ($char === "\x14" && $depth > 0) {
                $inCode[$depth] = false;
            } elseif ($char === "\x15" && $depth > 0) {
                unset($inCode[$depth--]);
            } elseif (! in_array(true, $inCode, true)) {
                $out .= $char;
            }
        }

        return strtr($out, ["\r" => "\n", "\x0B" => "\n", "\x0C" => "\n", "\x07" => "\t", "\x1E" => '-', "\x1F" => '', "\x01" => '', "\x08" => '']);
    }

    /** Page count from the document summary (PIDSI_PAGECOUNT), when Word saved one. */
    private function storedPageCount(CompoundFileReader $cfb): ?int
    {
        $summary = $cfb->stream("\x05SummaryInformation");

        if ($summary === null || strlen($summary) < 48) {
            return null;
        }

        $section = unpack('V', substr($summary, 44, 4))[1];
        $count = unpack('V', substr($summary, $section + 4, 4))[1] ?? 0;

        for ($i = 0; $i < min($count, 64); $i++) {
            $property = unpack('Vid/Voffset', substr($summary, $section + 8 + $i * 8, 8));

            if ($property['id'] === 14) { // PIDSI_PAGECOUNT, VT_I4
                $value = unpack('Vtype/lvalue', substr($summary, $section + $property['offset'], 8));

                return $value['type'] === 3 && $value['value'] > 0 ? $value['value'] : null;
            }
        }

        return null;
    }
}
