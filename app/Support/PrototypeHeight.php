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

    /** An explicitly labelled adult-weight estimate from a tabletop object on the 20kg load cell. */
    public static function demoKilograms(null|float|int|string $objectWeightKg): ?float
    {
        if ($objectWeightKg === null || ! is_numeric($objectWeightKg)) {
            return null;
        }

        $weight = (float) $objectWeightKg;
        if ($weight < 0.02 || $weight > 20.0) {
            return null;
        }

        // Maps 0.02–20 kg objects smoothly to realistic adult demo weights (e.g. 0.50 kg -> 60.0 kg).
        return round(min(140.0, 45.0 + 30.0 * $weight), 1);
    }
}
