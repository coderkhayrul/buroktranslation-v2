<?php

declare(strict_types=1);

namespace App\Services\Documents;

/**
 * Guards one analysis against hostile files: caps total decompressed bytes
 * (zip/deflate bombs) and wall time. Shared by all readers for a file.
 */
final class ReadLimits
{
    private int $inflatedBytes = 0;

    private readonly float $deadline;

    public function __construct(
        public readonly int $maxInflatedBytes,
        int $maxSeconds,
        public readonly int $maxPages,
    ) {
        $this->deadline = microtime(true) + $maxSeconds;
    }

    public static function fromConfig(): self
    {
        $limits = config('documents.limits');

        return new self((int) $limits['max_inflated_bytes'], (int) $limits['max_seconds'], (int) $limits['max_pages']);
    }

    /** Bytes still allowed to be decompressed. */
    public function remaining(): int
    {
        return max(0, $this->maxInflatedBytes - $this->inflatedBytes);
    }

    public function consume(int $bytes): void
    {
        $this->inflatedBytes += $bytes;

        if ($this->inflatedBytes > $this->maxInflatedBytes) {
            throw new DocumentAnalysisException('The file expands to more data than we can check online.');
        }
    }

    public function checkTime(): void
    {
        if (microtime(true) > $this->deadline) {
            throw new DocumentAnalysisException('The file took too long to read.');
        }
    }

    /**
     * Inflate zlib or raw deflate data in chunks, stopping as soon as the budget is used up.
     * Returns null when the data is not valid deflate data.
     */
    public function inflate(string $data, bool $zlibHeader): ?string
    {
        $out = $this->inflateChunks($data, $zlibHeader ? ZLIB_ENCODING_DEFLATE : ZLIB_ENCODING_RAW);

        if ($out === null && $zlibHeader) {
            $out = $this->inflateChunks(substr($data, 2), ZLIB_ENCODING_RAW); // header present but a bad checksum
        }

        return $out;
    }

    private function inflateChunks(string $data, int $encoding): ?string
    {
        $context = @inflate_init($encoding);

        if ($context === false) {
            return null;
        }

        $out = '';

        foreach (str_split($data, 65536) ?: [''] as $chunk) {
            $this->checkTime();
            $piece = @inflate_add($context, $chunk, ZLIB_SYNC_FLUSH);

            if ($piece === false) {
                return $out === '' ? null : $out; // keep what decoded before trailing junk
            }

            $this->consume(strlen($piece));
            $out .= $piece;

            if (inflate_get_status($context) === ZLIB_STREAM_END) {
                break;
            }
        }

        return $out;
    }
}
