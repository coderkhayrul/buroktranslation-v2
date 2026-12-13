<?php

declare(strict_types=1);

namespace Tests\Support;

/** Builds small but structurally real PDF, DOCX, DOC and PNG files for the analyzer tests. */
final class DocumentFixtures
{
    /**
     * @param  list<string>  $pageContents  one content stream per page
     * @param  bool  $objectStream  put the page tree inside a compressed object stream (PDF 1.5 style)
     */
    public static function pdf(array $pageContents, bool $compress = false, bool $objectStream = false, string $trailerExtra = ''): string
    {
        $objects = [];
        $count = count($pageContents);
        $kids = [];

        foreach ($pageContents as $i => $content) {
            $pageId = 3 + $i * 2;
            $kids[] = "$pageId 0 R";
            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents ".($pageId + 1)." 0 R >>";
            $data = $compress ? gzcompress($content) : $content;
            $objects[$pageId + 1] = '<< /Length '.strlen($data).($compress ? ' /Filter /FlateDecode' : '')." >>\nstream\n$data\nendstream";
        }

        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids)."] /Count $count >>";
        ksort($objects);

        if ($objectStream) {
            // Move the catalog, page tree and page dictionaries into one Flate object stream.
            $inside = array_filter($objects, fn (string $o): bool => ! str_contains($o, 'stream'));
            $header = '';
            $body = '';

            foreach ($inside as $id => $object) {
                $header .= "$id ".strlen($body).' ';
                $body .= $object."\n";
                unset($objects[$id]);
            }

            $data = gzcompress($header.$body);
            $objects[100] = '<< /Type /ObjStm /N '.count($inside).' /First '.strlen($header).' /Length '.strlen($data)." /Filter /FlateDecode >>\nstream\n$data\nendstream";
        }

        $pdf = "%PDF-1.5\n%\xE2\xE3\xCF\xD3\n";

        foreach ($objects as $id => $object) {
            $pdf .= "$id 0 obj\n$object\nendobj\n";
        }

        return $pdf."trailer\n<< /Root 1 0 R $trailerExtra >>\n%%EOF\n";
    }

    /** @param array<string, string> $files name => contents (the first is stored, the rest deflated) */
    public static function zip(array $files): string
    {
        $local = '';
        $central = '';
        $i = 0;

        foreach ($files as $name => $contents) {
            $method = $i++ === 0 ? 0 : 8;
            $data = $method === 8 ? gzdeflate($contents) : $contents;
            $crc = crc32($contents);
            $offset = strlen($local);
            $common = pack('vvvvvVVVvv', 20, 0, $method, 0, 0, $crc, strlen($data), strlen($contents), strlen($name), 0);
            $local .= "PK\x03\x04".$common.$name.$data;
            $central .= "PK\x01\x02".pack('v', 20).$common.pack('vvvVV', 0, 0, 0, 0, $offset).$name;
        }

        return $local.$central."PK\x05\x06".pack('vvvvVVv', 0, 0, count($files), count($files), strlen($central), strlen($local), 0);
    }

    /** @param list<string> $paragraphs */
    public static function docx(array $paragraphs, ?int $pages = null, string $header = ''): string
    {
        $w = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:mc="http://schemas.openxmlformats.org/markup-compatibility/2006"';
        $body = '';

        foreach ($paragraphs as $p) {
            // Split each paragraph over two runs to check runs are joined without a space.
            $half = intdiv(mb_strlen($p), 2);
            $body .= '<w:p><w:r><w:t xml:space="preserve">'.htmlspecialchars(mb_substr($p, 0, $half)).'</w:t></w:r><w:r><w:t xml:space="preserve">'.htmlspecialchars(mb_substr($p, $half)).'</w:t></w:r></w:p>';
        }

        // A text box saved twice (modern + fallback), and a deleted word and a field code that must not count.
        $body .= '<w:p><mc:AlternateContent><mc:Choice Requires="wps"><w:r><w:t>Boxed text</w:t></w:r></mc:Choice><mc:Fallback><w:r><w:t>Boxed text</w:t></w:r></mc:Fallback></mc:AlternateContent>'
            .'<w:del><w:r><w:delText>Removed</w:delText></w:r></w:del><w:r><w:instrText> PAGE </w:instrText></w:r></w:p>';

        $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>',
            'word/document.xml' => '<?xml version="1.0" encoding="UTF-8"?><w:document '.$w.'><w:body>'.$body.'</w:body></w:document>',
        ];

        if ($header !== '') {
            $files['word/header1.xml'] = '<?xml version="1.0" encoding="UTF-8"?><w:hdr '.$w.'><w:p><w:r><w:t>'.htmlspecialchars($header).'</w:t></w:r></w:p></w:hdr>';
        }

        if ($pages !== null) {
            $files['docProps/app.xml'] = '<?xml version="1.0" encoding="UTF-8"?><Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties"><Pages>'.$pages.'</Pages></Properties>';
        }

        return self::zip($files);
    }

    /**
     * A Word 97 .doc: an OLE compound file with WordDocument, 1Table and SummaryInformation.
     * The text is split into an 8-bit piece and a UTF-16 piece, as Word does.
     */
    public static function doc(string $latinText, string $unicodeText, ?int $pages = null, bool $encrypted = false, int $nFib = 0x00C1): string
    {
        $latin = mb_convert_encoding($latinText, 'Windows-1252', 'UTF-8');
        $unicode = mb_convert_encoding($unicodeText, 'UTF-16LE', 'UTF-8');
        $cp1 = strlen($latin);
        $cp2 = $cp1 + intdiv(strlen($unicode), 2);

        // WordDocument: FIB, then the 8-bit text at 0x800 and the UTF-16 text at 0xA00.
        $word = str_repeat("\0", 4096);
        $put = function (string &$buffer, int $at, string $bytes): void {
            $buffer = substr_replace($buffer, $bytes, $at, strlen($bytes));
        };
        $put($word, 0, pack('vvvvvv', 0xA5EC, $nFib, 0, 0x0409, 0, 0x0200 | ($encrypted ? 0x0100 : 0)));
        $put($word, 0x20, pack('v', 14));
        $put($word, 0x3E, pack('v', 22));
        $put($word, 0x4C, pack('VVV', $cp2, 0, 0));       // ccpText, ccpFtn, ccpHdd
        $put($word, 0x98, pack('v', 93));
        $put($word, 0x800, $latin);
        $put($word, 0xA00, $unicode);

        // 1Table: a Clx with one Prc to skip, then the piece table.
        $plc = pack('VVV', 0, $cp1, $cp2)
            .pack('vVv', 0, (0x800 * 2) | 0x40000000, 0)   // piece 1: compressed (8-bit)
            .pack('vVv', 0, 0xA00, 0);                      // piece 2: UTF-16
        $clx = "\x01".pack('v', 2)."\0\0"."\x02".pack('V', strlen($plc)).$plc;
        $table = str_pad("\0\0\0\0".$clx, 4096, "\0");
        $put($word, 0x9A + 33 * 8, pack('VV', 4, strlen($clx)));

        $summary = '';

        if ($pages !== null) {
            $summary = pack('vvV', 0xFFFE, 0, 0).str_repeat("\0", 16).pack('V', 1)
                .str_repeat("\x11", 16).pack('V', 48)
                .pack('VV', 8 + 8 + 8, 1).pack('VV', 14, 16).pack('Vl', 3, $pages);
        }

        return self::compoundFile(['WordDocument' => $word, '1Table' => $table] + ($summary !== '' ? ["\x05SummaryInformation" => $summary] : []));
    }

    /** @param array<string, string> $streams */
    private static function compoundFile(array $streams): string
    {
        $end = 0xFFFFFFFE;
        $sectors = [];
        $fat = [];
        $alloc = function (string $data) use (&$sectors, &$fat, $end): int {
            $start = count($sectors);

            foreach (str_split(str_pad($data, (int) max(512, ceil(strlen($data) / 512) * 512), "\0"), 512) as $i => $chunk) {
                $sectors[] = $chunk;
                $fat[] = $start + $i + 1;
            }

            $fat[count($fat) - 1] = $end;

            return $start;
        };

        $entries = [];
        $mini = '';
        $miniFat = [];

        foreach ($streams as $name => $data) {
            if (strlen($data) >= 4096) {
                $entries[] = [$name, 2, $alloc($data), strlen($data)];
            } else {
                $start = intdiv(strlen($mini), 64);
                $count = (int) ceil(strlen($data) / 64);
                $mini .= str_pad($data, $count * 64, "\0");

                for ($i = 0; $i < $count; $i++) {
                    $miniFat[] = $i === $count - 1 ? $end : $start + $i + 1;
                }

                $entries[] = [$name, 2, $start, strlen($data)];
            }
        }

        $miniStart = $mini === '' ? $end : $alloc($mini);
        $miniFatStart = $miniFat === [] ? $end : $alloc(pack('V*', ...$miniFat));
        array_unshift($entries, ['Root Entry', 5, $miniStart, strlen($mini)]);

        $dir = '';
        foreach ($entries as $i => [$name, $type, $start, $size]) {
            $utf16 = mb_convert_encoding($name, 'UTF-16LE', 'UTF-8')."\0\0";
            $dir .= str_pad($utf16, 64, "\0").pack('vCC', strlen($utf16), $type, 1)
                .pack('VVV', 0xFFFFFFFF, $i + 1 < count($entries) && $i > 0 ? $i + 1 : 0xFFFFFFFF, $i === 0 ? 1 : 0xFFFFFFFF)
                .str_repeat("\0", 16 + 4 + 16).pack('VVV', $start, $size, 0);
        }
        $dirStart = $alloc($dir);

        $fatSector = count($sectors);
        $fat[] = 0xFFFFFFFD;
        $sectors[] = str_pad(pack('V*', ...$fat), 512, "\xFF");

        $header = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1".str_repeat("\0", 16)
            .pack('vvvvv', 0x3E, 3, 0xFFFE, 9, 6).str_repeat("\0", 6)
            .pack('VVVVVVVVV', 0, 1, $dirStart, 0, 4096, $miniFatStart, $miniFat === [] ? 0 : 1, $end, 0)
            .pack('V', $fatSector).str_repeat("\xFF", 108 * 4);

        return $header.implode('', $sectors);
    }

    public static function png(): string
    {
        $image = imagecreatetruecolor(20, 10);
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    public static function jpeg(): string
    {
        $image = imagecreatetruecolor(20, 10);
        ob_start();
        imagejpeg($image);

        return (string) ob_get_clean();
    }
}
