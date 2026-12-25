<?php

/*
 * How the app writes figures. Every amount on screen goes through here, so a
 * bill, an account and a report can never spell the same sum differently.
 */

if (! function_exists('num')) {
    /** A number in the page's language: 1.326,09 in Greek, 1,326.09 in English. */
    function num($value, int $decimals = 2): string
    {
        [$point, $thousands] = app()->getLocale() === 'el' ? [',', '.'] : ['.', ','];

        return str_replace('-', '−', number_format((float) $value, $decimals, $point, $thousands));
    }
}

if (! function_exists('qty')) {
    /** A quantity without trailing zeros: 1,5 rather than 1,50, and 2 rather than 2,0. */
    function qty($value, int $decimals = 2): string
    {
        $text = num($value, $decimals);
        $point = app()->getLocale() === 'el' ? ',' : '.';

        return str_contains($text, $point) ? rtrim(rtrim($text, '0'), $point) : $text;
    }
}

if (! function_exists('currency_sign')) {
    /** The sign for a currency code; anything unknown is written as it came. */
    function currency_sign(?string $currency): string
    {
        return ['EUR' => '€', 'USD' => '$', 'GBP' => '£', 'CHF' => 'Fr', 'CAD' => 'CA$', 'AUD' => 'A$', 'JPY' => '¥'][$currency] ?? (string) ($currency ?: '€');
    }
}

if (! function_exists('money')) {
    /** An amount with its currency after it: 1.326,09 €. */
    function money($value, ?string $currency = null, int $decimals = 2): string
    {
        $currency ??= auth()->user()?->currency_code ?? 'EUR';

        // A no-break space, so the sign never ends up on a line of its own.
        return num($value, $decimals) . "\u{00A0}" . currency_sign($currency);
    }
}
