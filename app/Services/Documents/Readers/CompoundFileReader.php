<?php

declare(strict_types=1);

namespace App\Services\Documents\Readers;

use App\Services\Documents\DocumentAnalysisException;
use App\Services\Documents\ReadLimits;

/**
 * Minimal read-only reader for OLE compound files (the container of legacy .doc files).
 * Follows the FAT / mini FAT sector chains to return whole streams by name.
 */
final class CompoundFileReader
{
    private const SIGNATURE = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";
    private const END_OF_CHAIN = 0xFFFFFFFE;
    private const FREE = 0xFFFFFFFF;

    private int $sectorSize;
    private int $miniSectorSize;
    private int $miniCutoff;

    /** @var list<int> */
    private array $fat = [];

    /** @var list<int> */
    private array $miniFat = [];

    /** @var array<string, array{start: int, size: int}> */
    private array $streams = [];

    private string $miniStream = '';

    public function __construct(private readonly string $bytes, private readonly ReadLimits $limits)
    {
        if (strlen($bytes) < 512 || ! str_starts_with($bytes, self::SIGNATURE)) {
            throw new DocumentAnalysisException('This is not a valid Word (.doc) file.');
        }

        $h = unpack('vminor/vmajor/vorder/vsectorShift/vminiShift', substr($bytes, 24, 10));
        $this->sectorSize = 1 << $h['sectorShift'];
        $this->miniSectorSize = 1 << $h['miniShift'];

        if (! in_array($this->sectorSize, [512, 4096], true) || $this->miniSectorSize !== 64) {
            throw new DocumentAnalysisException('The Word file is damaged.');
        }

        $f = unpack('VfatSectors/VdirStart/Vtx/Vcutoff/VminiFatStart/VminiFatSectors/VdifatStart/VdifatSectors', substr($bytes, 44, 32));
        $this->miniCutoff = $f['cutoff'];

        $this->readFat($f['difatStart'], $f['difatSectors']);
        $this->readDirectory($f['dirStart']);

        if ($f['miniFatStart'] !== self::END_OF_CHAIN && $f['miniFatSectors'] > 0) {
            $this->miniFat = array_values(unpack('V*', $this->chain($f['miniFatStart'])) ?: []);
        }
    }

    public function has(string $name): bool
    {
        return isset($this->streams[$name]);
    }

    public function stream(string $name): ?string
    {
        $entry = $this->streams[$name] ?? null;

        if ($entry === null) {
            return null;
        }

        $data = $entry['size'] < $this->miniCutoff
            ? $this->miniChain($entry['start'], $entry['size'])
            : $this->chain($entry['start']);

        return substr($data, 0, $entry['size']);
    }

    private function sector(int $id): string
    {
        $data = substr($this->bytes, ($id + 1) * $this->sectorSize, $this->sectorSize);

        if (strlen($data) !== $this->sectorSize) {
            throw new DocumentAnalysisException('The Word file is damaged.');
        }

        return $data;
    }

    private function chain(int $start): string
    {
        $out = '';
        $seen = [];

        for ($id = $start; $id !== self::END_OF_CHAIN && $id !== self::FREE; $id = $this->fat[$id] ?? self::END_OF_CHAIN) {
            if (isset($seen[$id])) {
                throw new DocumentAnalysisException('The Word file is damaged.'); // looping chain
            }

            $seen[$id] = true;
            $out .= $this->sector($id);
            $this->limits->consume($this->sectorSize);
        }

        return $out;
    }

    private function miniChain(int $start, int $size): string
    {
        $out = '';
        $seen = [];

        for ($id = $start; $id !== self::END_OF_CHAIN && $id !== self::FREE && strlen($out) < $size; $id = $this->miniFat[$id] ?? self::END_OF_CHAIN) {
            if (isset($seen[$id])) {
                throw new DocumentAnalysisException('The Word file is damaged.');
            }

            $seen[$id] = true;
            $out .= substr($this->miniStream, $id * $this->miniSectorSize, $this->miniSectorSize);
        }

        return $out;
    }

    private function readFat(int $difatStart, int $difatSectors): void
    {
        $fatSectorIds = array_values(unpack('V109', substr($this->bytes, 76, 436)));
        $next = $difatStart;

        for ($i = 0; $i < $difatSectors && $next !== self::END_OF_CHAIN && $next !== self::FREE; $i++) {
            $ids = array_values(unpack('V*', $this->sector($next)));
            $next = array_pop($ids);
            array_push($fatSectorIds, ...$ids);
        }

        foreach ($fatSectorIds as $id) {
            if ($id === self::FREE || $id === self::END_OF_CHAIN) {
                continue;
            }

            array_push($this->fat, ...array_values(unpack('V*', $this->sector($id))));
            $this->limits->checkTime();
        }
    }

    private function readDirectory(int $start): void
    {
        $directory = $this->chain($start);

        for ($pos = 0; $pos + 128 <= strlen($directory); $pos += 128) {
            $entry = substr($directory, $pos, 128);
            $nameLength = unpack('v', substr($entry, 64, 2))[1];
            $type = ord($entry[66]);

            if ($type === 0 || $nameLength < 2 || $nameLength > 64) {
                continue;
            }

            $name = mb_convert_encoding(substr($entry, 0, $nameLength - 2), 'UTF-8', 'UTF-16LE');
            $info = unpack('Vstart/Vsize', substr($entry, 116, 8));

            if ($type === 5) { // root entry: owns the mini stream
                $this->miniStream = $info['start'] === self::END_OF_CHAIN ? '' : substr($this->chain($info['start']), 0, $info['size']);
            } elseif ($type === 2) {
                $this->streams[$name] ??= ['start' => $info['start'], 'size' => $info['size']];
            }
        }
    }
}
