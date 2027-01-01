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
        if ($height < 1.5 || $height > 25.0) {
            return null;
        }

        // 1.5 cm -> 141 cm, 3 cm -> 147 cm, 7.5 cm -> 165 cm, 10 cm -> 175 cm (capped at 200 cm).
        return round(min(200.0, 135.0 + 4.0 * $height), 1);
    }

    /** An explicitly labelled adult-weight estimate from a tabletop object on the 20kg load cell. */
    public static function demoKilograms(null|float|int|string $objectWeightKg): ?float
    {
        if ($objectWeightKg === null || ! is_numeric($objectWeightKg)) {
            return null;
        }

        $weight = (float) $objectWeightKg;
        if ($weight < 0.005 || $weight > 20.0) {
            return null;
        }

        // Maps 5g–1kg objects proportionally across realistic adult weights (38.4 kg – 120.0 kg),
        // and 1–20 kg objects smoothly up to 160.0 kg.
        if ($weight <= 1.0) {
            return round(38.0 + 82.0 * $weight, 1);
        }

        return round(min(160.0, 120.0 + 4.0 * ($weight - 1.0)), 1);
    }
}
