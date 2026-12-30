<?php

namespace App\Support;

/**
 * Prices are whole cents in the one shop currency.
 */
class Money
{
    public const CURRENCY = 'USD';

    public static function format(int $cents): string
    {
        return '$'.number_format($cents / 100, 2);
    }

    /** As payment providers expect it: "12.50". */
    public static function decimal(int $cents): string
    {
        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }

    /** Reads "12.5" without rounding errors; validate the format first. */
    public static function cents(string|int|float $amount): int
    {
        [$whole, $fraction] = [...explode('.', (string) $amount, 2), ''];

        return (int) $whole * 100 + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }
}
