<?php

namespace App\Support;

final class PrototypeHeight
{
    /** An explicitly labelled adult-height estimate from a small test object. */
    public static function demoCentimetres(null|float|int|string $objectHeight): ?float
    {
        if ($objectHeight === null || ! is_numeric($objectHeight)) {
            return null;
        }

        $height = (float) $objectHeight;
        if ($height < 5 || $height > 23) {
            return null;
        }

        // 7.5 cm -> 165 cm, 10 cm -> 175 cm; the result is never a real body measurement.
        return round(135 + 4 * $height, 1);
    }
}
