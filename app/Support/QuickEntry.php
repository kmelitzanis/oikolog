<?php

namespace App\Support;

/**
 * Reads what someone typed in one go: "2 γάλα, 1,5 κιλό πατάτες, ψωμί".
 *
 * Entries are split on commas, semicolons and new lines. A number may come
 * first or last, with or without a unit; whatever is left is the name.
 */
class QuickEntry
{
    public const MAX_ENTRIES = 50;

    private const NUMBER = '\d{1,4}(?:[.,]\d{1,2})?';

    /** @return list<string> */
    public static function split(string $text): array
    {
        // A comma between two digits is a decimal, not a separator.
        $parts = preg_split('/[\r\n;]+|,(?!\d)|(?<!\d),/u', $text) ?: [];
        $parts = array_values(array_filter(array_map('trim', $parts), fn ($part) => $part !== ''));

        return array_slice($parts, 0, self::MAX_ENTRIES);
    }

    /** @return array{name: string, quantity: float|null, unit: string|null} */
    public static function parse(string $entry): array
    {
        $entry = trim(preg_replace('/\s+/u', ' ', $entry));
        $n = self::NUMBER;

        // "2 γάλα", "2x γάλα", "1.5 kg πατάτες", "500γρ κιμά"
        if (preg_match("/^($n)(\s*[xX×χΧ]\s+|\s*)(\p{L}.*)$/u", $entry, $m)) {
            [$first, $rest] = array_pad(explode(' ', $m[3], 2), 2, '');
            $unit = $rest !== '' ? Units::canonical($first) : null;

            // Glued to a word that is no unit it is part of a name: "7up".
            if ($unit || $m[2] !== '') {
                return self::entry($unit ? $rest : $m[3], $m[1], $unit);
            }
        }

        // "πατάτες 2 κιλά", "γάλα x2", "γάλα 2"
        if (preg_match("/^(.*\p{L}\S*)\s+[xX×χΧ]?\s*($n)(?:\s*(\p{L}[\p{L}.]*))?$/u", $entry, $m)) {
            $unit = isset($m[3]) ? Units::canonical($m[3]) : null;
            if ($unit || ! isset($m[3])) {
                return self::entry($m[1], $m[2], $unit);
            }
        }

        return ['name' => $entry, 'quantity' => null, 'unit' => null];
    }

    private static function entry(string $name, string $number, ?string $unit): array
    {
        $quantity = (float) str_replace(',', '.', $number);

        return ['name' => trim($name), 'quantity' => $quantity >= 0.1 ? $quantity : null, 'unit' => $unit];
    }
}
