<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Pricing\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_parsing_and_formatting(): void
    {
        $this->assertSame(220_000, Money::toMicros('22'));
        $this->assertSame(850, Money::toMicros('0.085'));
        $this->assertSame(1995, Money::toCents('19.95'));
        $this->assertSame('19.95', Money::format(1995));
        $this->assertSame('0.05', Money::format(5));
        $this->assertSame('-1.50', Money::format(-150));
        $this->assertSame('$1,234.50', Money::display(123450));
    }

    public function test_rounding_is_half_up_and_exact(): void
    {
        // 0.085 × 333 words = 28.305 -> 28.31
        $this->assertSame(2831, Money::microsToCents(333 * Money::toMicros('0.085')));
        // 0.1 + 0.2 style float errors can't happen: 3 × 0.1 per word = 0.30 exactly.
        $this->assertSame(30, Money::microsToCents(3 * Money::toMicros('0.1')));
        // 50% of $25.01 = 12.505 -> 12.51; 12.5% of $10 = 1.25
        $this->assertSame(1251, Money::percentOf(2501, 50));
        $this->assertSame(125, Money::percentOf(1000, '12.5'));
    }

    public function test_rejects_bad_amounts(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::toMicros('1.23456');
    }
}
