<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Support;

use GouveaTech\FormBuilder\Exception\InvalidDefinitionException;

/**
 * Exact decimal numbers as canonical strings ("-1234.5", "0.05"), compared and checked through scaled integers.
 * No floating point is ever used. Values are limited to 18 significant digits so that every scaled value fits
 * a 64-bit integer.
 *
 * @internal
 */
final class Decimal
{
    public const MAX_DIGITS = 18;
    public const MAX_SCALE = 8;

    private function __construct()
    {
    }

    /** Canonical form: optional "-", no leading zeros, "." before the fraction, no trailing fraction zeros. */
    public static function isCanonical(string $value): bool
    {
        return preg_match('/\A-?(?:0|[1-9][0-9]*)(?:\.[0-9]*[1-9])?\z/D', $value) === 1 && $value !== '-0';
    }

    /**
     * Canonical form of a definition bound such as "10", "0.50" or "-3"; refuses anything else.
     */
    public static function bound(string $value, string $what): string
    {
        $parsed = self::parsePlain($value);
        if ($parsed === null) {
            throw new InvalidDefinitionException(sprintf('The %s must be a decimal number written with "." such as "10" or "0.5".', $what));
        }

        return $parsed;
    }

    /**
     * Parse a number written with "." as decimal separator and no grouping ("12", "-0.50", "3."). Returns the
     * canonical form, or null when the text is not such a number or exceeds the digit limit.
     */
    public static function parsePlain(string $text): ?string
    {
        if (preg_match('/\A(-?)([0-9]{1,18})(?:\.([0-9]{0,8}))?\z/D', $text, $m) !== 1) {
            return null;
        }

        return self::canonical($m[1] === '-', $m[2], $m[3] ?? '');
    }

    /**
     * Parse a number typed by a person: "1.234,56" or "1234,56" with a decimal comma, "1,234.56" or "1234.56"
     * with a decimal point, depending on $decimalSeparator. Grouping separators must be in valid positions.
     * In comma locales a single "." followed by exactly three digits is a thousands separator ("1.234" = 1234);
     * otherwise a lone "." is accepted as a decimal point ("12.5").
     *
     * @return array{0: ?string, 1: int} canonical value (or null when unreadable) and the number of decimals typed
     */
    public static function parseLocalized(string $text, string $decimalSeparator): array
    {
        $text = str_replace(["\u{00A0}", "\u{202F}", ' '], '', $text);
        if ($text === '' || strlen($text) > 40) {
            return [null, 0];
        }
        $negative = false;
        if ($text[0] === '-' || $text[0] === '+') {
            $negative = $text[0] === '-';
            $text = substr($text, 1);
        }
        $group = $decimalSeparator === ',' ? '.' : ',';
        if ($decimalSeparator === ',' && !str_contains($text, ',') && substr_count($text, '.') === 1
            && preg_match('/\A[0-9]+\.[0-9]{3}\z/D', $text) !== 1
        ) {
            // "12.5" in a comma locale: a decimal point typed on a numeric keypad.
            $decimalSeparator = '.';
            $group = '';
        }
        $parts = $decimalSeparator === '' ? [$text] : explode($decimalSeparator, $text);
        if (count($parts) > 2) {
            return [null, 0];
        }
        $integer = $parts[0];
        $fraction = $parts[1] ?? '';
        if ($group !== '' && str_contains($integer, $group)) {
            if (preg_match('/\A[0-9]{1,3}(?:' . preg_quote($group, '/') . '[0-9]{3})+\z/D', $integer) !== 1) {
                return [null, 0];
            }
            $integer = str_replace($group, '', $integer);
        }
        if (preg_match('/\A[0-9]*\z/D', $integer) !== 1 || preg_match('/\A[0-9]*\z/D', $fraction) !== 1 || ($integer === '' && $fraction === '')) {
            return [null, 0];
        }
        if ($integer === '') {
            $integer = '0';
        }
        $integer = ltrim($integer, '0');
        if (strlen($integer) + strlen(rtrim($fraction, '0')) > self::MAX_DIGITS) {
            return [null, 0];
        }

        return [self::canonical($negative, $integer === '' ? '0' : $integer, $fraction), strlen($fraction)];
    }

    public static function scaleOf(string $canonical): int
    {
        $dot = strpos($canonical, '.');

        return $dot === false ? 0 : strlen($canonical) - $dot - 1;
    }

    public static function isNegative(string $canonical): bool
    {
        return str_starts_with($canonical, '-');
    }

    /** Exact comparison of two canonical values by their digits (no integer or float conversion). */
    public static function compare(string $a, string $b): int
    {
        $negativeA = self::isNegative($a);
        $negativeB = self::isNegative($b);
        if ($negativeA !== $negativeB) {
            return $negativeA ? -1 : 1;
        }
        [$integerA, $fractionA] = array_pad(explode('.', ltrim($a, '-'), 2), 2, '');
        [$integerB, $fractionB] = array_pad(explode('.', ltrim($b, '-'), 2), 2, '');
        $width = max(strlen($integerA), strlen($integerB));
        $scale = max(strlen($fractionA), strlen($fractionB));
        $digitsA = str_pad($integerA, $width, '0', STR_PAD_LEFT) . str_pad($fractionA, $scale, '0');
        $digitsB = str_pad($integerB, $width, '0', STR_PAD_LEFT) . str_pad($fractionB, $scale, '0');
        $order = strcmp($digitsA, $digitsB) <=> 0;

        return $negativeA ? -$order : $order;
    }

    /**
     * True when ($value - $base) is a whole multiple of $step. False when the numbers, aligned to a common scale,
     * would not fit a 64-bit integer: such a value cannot be proven to respect the step.
     */
    public static function isMultiple(string $value, string $base, string $step): bool
    {
        $scale = max(self::scaleOf($value), self::scaleOf($base), self::scaleOf($step));
        $stepScaled = self::scaled($step, $scale);
        $valueScaled = self::scaled($value, $scale);
        $baseScaled = self::scaled($base, $scale);
        if ($stepScaled === null || $valueScaled === null || $baseScaled === null) {
            return false;
        }
        if ($stepScaled <= 0) {
            return true;
        }

        return ($valueScaled - $baseScaled) % $stepScaled === 0;
    }

    /** Fixed number of decimals, padding with zeros (never rounding: the caller checked the scale). */
    public static function fixed(string $canonical, int $scale): string
    {
        $negative = self::isNegative($canonical);
        $unsigned = ltrim($canonical, '-');
        [$integer, $fraction] = array_pad(explode('.', $unsigned, 2), 2, '');
        $fraction = str_pad($fraction, $scale, '0');
        $result = $scale > 0 ? $integer . '.' . $fraction : $integer;

        return $negative ? '-' . $result : $result;
    }

    /** Display form with the locale separators and thousands grouping ("-1.234,50"). */
    public static function format(string $canonical, int $scale, string $decimalSeparator): string
    {
        $fixed = self::fixed($canonical, $scale);
        $negative = self::isNegative($fixed);
        [$integer, $fraction] = array_pad(explode('.', ltrim($fixed, '-'), 2), 2, '');
        $group = $decimalSeparator === ',' ? '.' : ',';
        $grouped = strrev(implode($group, str_split(strrev($integer), 3)));
        $result = $fraction === '' ? $grouped : $grouped . $decimalSeparator . $fraction;

        return $negative ? '-' . $result : $result;
    }

    private static function canonical(bool $negative, string $integer, string $fraction): ?string
    {
        $integer = ltrim($integer, '0');
        $integer = $integer === '' ? '0' : $integer;
        $fraction = rtrim($fraction, '0');
        if (strlen($integer) + strlen($fraction) > self::MAX_DIGITS || strlen($fraction) > self::MAX_SCALE) {
            return null;
        }
        $value = $fraction === '' ? $integer : $integer . '.' . $fraction;

        return $negative && $value !== '0' ? '-' . $value : $value;
    }

    /** Scaled integer, or null when it has more than 17 digits (so that differences cannot overflow either). */
    private static function scaled(string $canonical, int $scale): ?int
    {
        $negative = self::isNegative($canonical);
        [$integer, $fraction] = array_pad(explode('.', ltrim($canonical, '-'), 2), 2, '');
        $digits = ltrim($integer . str_pad($fraction, $scale, '0'), '0');
        if (strlen($digits) > 17) {
            return null;
        }
        $value = $digits === '' ? 0 : (int) $digits;

        return $negative ? -$value : $value;
    }
}
