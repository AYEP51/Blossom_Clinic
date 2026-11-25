<?php

namespace App\Support;

final class PrototypeHeight
{
    /** A visual demonstration only: a 10 cm object appears as 100 cm. */
    public static function demoCentimetres(null|float|int|string $objectHeight): ?float
    {
        if ($objectHeight === null || ! is_numeric($objectHeight)) {
            return null;
        }

        $height = (float) $objectHeight;
        if ($height < 5 || $height > 23) {
            return null;
        }

        return round($height * 10, 1);
    }
}
