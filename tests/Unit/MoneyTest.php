<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

/**
 * Money is the only place in the app allowed to convert between "what a human
 * types" and "what the database stores". These tests pin down the edges: an
 * off-by-one centavo is invisible in review and very visible in a report.
 */
class MoneyTest extends TestCase
{
    public function test_it_parses_plain_amounts(): void
    {
        $this->assertSame(0, Money::toMinor(null));
        $this->assertSame(0, Money::toMinor(''));
        $this->assertSame(125000, Money::toMinor('1250'));
        $this->assertSame(125050, Money::toMinor('1250.50'));
        $this->assertSame(50, Money::toMinor('0.5'));
        $this->assertSame(29, Money::toMinor('0.29'));
    }

    public function test_it_ignores_separators_and_spaces(): void
    {
        $this->assertSame(125000, Money::toMinor('1,250'));
        $this->assertSame(1250500, Money::toMinor('12 505.00'));
    }

    public function test_it_handles_negative_amounts(): void
    {
        $this->assertSame(-1250, Money::toMinor('-12.50'));
    }

    public function test_it_truncates_rather_than_inventing_a_centavo(): void
    {
        // 12.349 is not a representable amount; 12.34 is.
        $this->assertSame(1234, Money::toMinor('12.349'));
    }

    public function test_it_formats_with_the_right_symbol_and_grouping(): void
    {
        $this->assertSame('₱1,250.00', Money::format(125000));
        $this->assertSame('₱0.29', Money::format(29));
        $this->assertSame('-₱12.50', Money::format(-1250));
        $this->assertSame('$12.00', Money::format(1200, 'USD'));
        // Unknown currencies fall back to the code, never a guessed symbol.
        $this->assertSame('CHF 12.00', Money::format(1200, 'CHF'));
    }

    public function test_it_round_trips_through_the_form_value(): void
    {
        $this->assertSame('1250.00', Money::toDecimal(125000));
        $this->assertSame('0.29', Money::toDecimal(29));
        $this->assertSame('-12.50', Money::toDecimal(-1250));

        $this->assertSame(125000, Money::toMinor(Money::toDecimal(125000)));
        $this->assertSame(29, Money::toMinor(Money::toDecimal(29)));
    }
}
