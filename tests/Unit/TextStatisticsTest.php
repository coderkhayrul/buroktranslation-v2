<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Documents\TextStatistics;
use PHPUnit\Framework\TestCase;

class TextStatisticsTest extends TestCase
{
    public function test_counts_words_and_characters_without_spaces(): void
    {
        $this->assertSame(['words' => 0, 'characters' => 0], TextStatistics::count("  \n\t "));
        $this->assertSame(['words' => 6, 'characters' => 35], TextStatistics::count("Don't  re-enter the U.S. date: 12/05/2024\n"));
        $this->assertSame(['words' => 2, 'characters' => 9], TextStatistics::count('Привет мир'));
        $this->assertSame(['words' => 3, 'characters' => 14], TextStatistics::count('আমার সোনার বাংলা')); // vowel signs are characters too
    }

    public function test_chinese_and_japanese_characters_count_as_words(): void
    {
        $this->assertSame(4, TextStatistics::count('出生证明')['words']);
        $this->assertSame(5, TextStatistics::count('出生 ID card 证')['words']); // 出 生 ID card 证
    }

    public function test_invalid_bytes_and_control_characters_are_cleaned(): void
    {
        $this->assertSame(2, TextStatistics::count("Hello\x00\x07world \xFF\xFE")['words']);
    }
}
