<?php

namespace Tests\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_parses_brazilian_and_us_formats(): void
    {
        $this->assertSame(1250, Money::toCents('12,50'));
        $this->assertSame(123456, Money::toCents('1.234,56'));
        $this->assertSame(123456, Money::toCents('1,234.56'));
        $this->assertSame(1000, Money::toCents('R$ 10,00'));
        $this->assertSame(1990, Money::toCents(19.9));
    }

    public function test_rounds_half_up_and_never_uses_float_drift(): void
    {
        $this->assertSame(1, Money::toCents('0.005'));
        $this->assertSame(0, Money::toCents('0.004'));
        // 1,5 x 19,99 = 29,985 -> 29,99
        $this->assertSame(2999, Money::lineTotal(1500, 1999));
        $this->assertSame(1050, Money::lineTotal(1000, 1050));
    }

    public function test_formats_for_database_and_display(): void
    {
        $this->assertSame('0.05', Money::fromCents(5));
        $this->assertSame('1234.56', Money::fromCents(123456));
        $this->assertSame('1.500', Money::fromMilli(1500));
        $this->assertSame('R$ 1.234,50', Money::brl('1234.5'));
        $this->assertSame('1,5', Money::qty('1.500'));
        $this->assertSame('1.000', Money::qty('1000.000'));
    }

    public function test_rejects_invalid_values(): void
    {
        foreach (['', 'abc', '1..2'] as $bad) {
            try {
                Money::toCents($bad);
                $this->fail("Deveria rejeitar '{$bad}'");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
