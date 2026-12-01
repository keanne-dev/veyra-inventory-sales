<?php

namespace App\Support;

/**
 * Money, handled as integers.
 *
 * The database never stores `1250.00` as a float — floats cannot represent
 * 0.10 exactly, and centavos go missing the moment you aggregate. Instead the
 * whole app stores *minor units* (centavos): ₱1,250.00 is the integer 125000.
 *
 * This class is the single place that converts between the two worlds:
 *   - `toMinor()`   parses what a human typed in a form
 *   - `format()`    renders an integer for display
 *   - `toDecimal()` gives a form its current value back
 *
 * Parsing is done with string arithmetic, not floating point, so an input like
 * `0.29` cannot drift into 28 centavos.
 */
final class Money
{
    /** Minor units per major unit: 100 centavos in a peso. */
    public const PRECISION = 2;

    /**
     * Currency symbols we can display. Anything else falls back to the code
     * (e.g. "CHF 12.00"), which is clearer than guessing an icon.
     */
    private const SYMBOLS = [
        'PHP' => '₱',
        'USD' => '$',
        'EUR' => '€',
        'GBP' => '£',
        'JPY' => '¥',
    ];

    /**
     * Parse a human-entered amount ("1,250.5") into minor units (125050).
     *
     * Accepts an optional sign, thousands separators and spaces. Values are
     * truncated (not rounded) beyond the supported precision, because silently
     * inventing a centavo is worse than dropping an unrepresentable one.
     */
    public static function toMinor(string|int|float|null $amount, int $precision = self::PRECISION): int
    {
        if ($amount === null) {
            return 0;
        }

        $value = trim((string) $amount);

        if ($value === '') {
            return 0;
        }

        $negative = str_starts_with($value, '-');

        // Remove signs, separators and spaces before splitting.
        $value = ltrim($value, '+-');
        $value = str_replace([',', ' ', "\u{00A0}"], '', $value);

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        $whole = (int) ($whole === '' ? '0' : $whole);

        // Pad "1.5" to "50" so it means 1.50, not 1.05.
        $fraction = str_pad(substr($fraction, 0, $precision), $precision, '0');

        $minor = $whole * (10 ** $precision) + (int) $fraction;

        return $negative ? -$minor : $minor;
    }

    /**
     * Render minor units for display: 125000 → "₱1,250.00".
     */
    public static function format(int $minor, string $currency = 'PHP', int $precision = self::PRECISION): string
    {
        $negative = $minor < 0;
        $minor = abs($minor);

        $major = intdiv($minor, 10 ** $precision);
        $remainder = $minor % (10 ** $precision);

        $amount = number_format($major);

        if ($precision > 0) {
            $amount .= '.'.str_pad((string) $remainder, $precision, '0', STR_PAD_LEFT);
        }

        return ($negative ? '-' : '').self::symbol($currency).$amount;
    }

    /**
     * The value a form field should start with: 125000 → "1250.00".
     * No symbol, no thousands separator — parsers choke on both.
     */
    public static function toDecimal(int $minor, int $precision = self::PRECISION): string
    {
        $sign = $minor < 0 ? '-' : '';
        $minor = abs($minor);

        $major = intdiv($minor, 10 ** $precision);

        if ($precision === 0) {
            return $sign.(string) $major;
        }

        $remainder = $minor % (10 ** $precision);

        return $sign.$major.'.'.str_pad((string) $remainder, $precision, '0', STR_PAD_LEFT);
    }

    public static function symbol(string $currency): string
    {
        return self::SYMBOLS[strtoupper($currency)] ?? strtoupper($currency).' ';
    }
}
