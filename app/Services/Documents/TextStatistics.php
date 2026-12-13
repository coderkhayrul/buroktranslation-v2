<?php

declare(strict_types=1);

namespace App\Services\Documents;

/**
 * Counts words and characters the way translators bill them.
 *
 * - A word is a run of letters/digits; ' ’ . - / inside it are allowed ("don't", "re-enter", "U.S", "12/05/2024").
 * - Chinese and Japanese characters count as one word each (no spaces between words).
 * - Characters exclude spaces and line breaks.
 */
final class TextStatistics
{
    private const CJK = '\p{Han}\p{Hiragana}\p{Katakana}';

    /** @return array{words: int, characters: int} */
    public static function count(string $text): array
    {
        $text = self::clean($text);

        if ($text === '') {
            return ['words' => 0, 'characters' => 0];
        }

        $cjk = (int) preg_match_all('/['.self::CJK.']/u', $text);
        $other = (int) preg_match_all('/(?:(?!['.self::CJK.'])[\p{L}\p{N}])(?:(?!['.self::CJK.'])[\p{L}\p{N}\p{M}]|[\'’.\-\/](?=[\p{L}\p{N}]))*/u', $text);

        return [
            'words' => $cjk + $other,
            'characters' => (int) preg_match_all('/[^\s\p{Z}\p{C}]/u', $text),
        ];
    }

    /** Valid UTF-8 with control characters (except whitespace) replaced by spaces. */
    public static function clean(string $text): string
    {
        if (! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
        }

        return trim((string) preg_replace('/[^\P{C}\t\n\r]+/u', ' ', $text));
    }
}
