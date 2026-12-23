<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * Names start with a capital, however they were typed: "γάλα" is "Γάλα".
 * Applied on reading as well, so names stored before this look the same.
 * Only the first letter is touched: "Coca Cola" and "7up" stay as they are.
 */
trait CapitalizesName
{
    protected function name(): Attribute
    {
        $capitalize = fn (?string $name) => $name === null
            ? null
            : mb_convert_case(mb_substr($name = ltrim($name), 0, 1), MB_CASE_TITLE) . mb_substr($name, 1);

        return Attribute::make(get: $capitalize, set: $capitalize);
    }
}
