<?php

declare(strict_types=1);

namespace App\Services\Documents\Readers;

use App\Services\Documents\DocumentAnalysisException;
use App\Services\Documents\ReadLimits;

/**
 * Minimal read-only ZIP reader (stored and deflated entries), enough for .docx.
 * Pure PHP, so the zip extension is not required. Entry names are never used as file paths.
 */
final class ZipReader
{
    /** @var array<string, array{method: int, compressed: int, size: int, offset: int}> */
    private array $entries = [];

    public function __construct(private readonly string $bytes, private readonly ReadLimits $limits)
    {
        $this->readCentralDirectory();
    }

    public function has(string $name): bool
    {
        return isset($this->entries[$name]);
    }

    /** @return list<string> */
    public function names(): array
    {
        return array_keys($this->entries);
    }

    public function read(string $name): ?string
    {
        $entry = $this->entries[$name] ?? null;

        if ($entry === null) {
            return null;
        }

        $header = substr($this->bytes, $entry['offset'], 30);

        if (strlen($header) < 30 || ! str_starts_with($header, "PK\x03\x04")) {
            throw new DocumentAnalysisException('The Word file is damaged.');
        }

        $local = unpack('vnameLength/vextraLength', substr($header, 26, 4));
        $data = substr($this->bytes, $entry['offset'] + 30 + $local['nameLength'] + $local['extraLength'], $entry['compressed']);

        return match ($entry['method']) {
            0 => $this->stored($data),
            8 => $this->limits->inflate($data, false) ?? throw new DocumentAnalysisException('The Word file is damaged.'),
            default => throw new DocumentAnalysisException('The Word file uses an unsupported compression method.'),
        };
    }

    private function stored(string $data): string
    {
        $this->limits->consume(strlen($data));

        return $data;
    }

    private function readCentralDirectory(): void
    {
        // End of central directory: last 22 bytes plus an optional comment of up to 64 KB.
        $tail = substr($this->bytes, -min(strlen($this->bytes), 22 + 65535));
        $at = strrpos($tail, "PK\x05\x06");

        if ($at === false || strlen($tail) - $at < 22) {
            throw new DocumentAnalysisException('This is not a valid Word (.docx) file.');
        }

        $end = unpack('vdisk/vcdDisk/vdiskEntries/ventries/Vsize/Voffset', substr($tail, $at + 4, 16));

        if ($end['offset'] === 0xFFFFFFFF || $end['entries'] === 0xFFFF) {
            throw new DocumentAnalysisException('Very large Word files (ZIP64) are not supported online.');
        }

        $pos = $end['offset'];

        for ($i = 0; $i < $end['entries'] && $i < 5000; $i++) {
            $record = substr($this->bytes, $pos, 46);

            if (strlen($record) < 46 || ! str_starts_with($record, "PK\x01\x02")) {
                throw new DocumentAnalysisException('The Word file is damaged.');
            }

            $e = unpack('vmethod/vtime/vdate/Vcrc/Vcompressed/Vsize/vnameLength/vextraLength/vcommentLength/vdisk/vinternal/Vexternal/Voffset', substr($record, 10, 36));
            $name = substr($this->bytes, $pos + 46, $e['nameLength']);
            $this->entries[$name] = ['method' => $e['method'], 'compressed' => $e['compressed'], 'size' => $e['size'], 'offset' => $e['offset']];
            $pos += 46 + $e['nameLength'] + $e['extraLength'] + $e['commentLength'];
        }
    }
}
