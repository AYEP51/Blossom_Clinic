<?php

namespace App\Support;

use Carbon\CarbonImmutable;

final class ClinicHours
{
    public const TIMEZONE = 'Asia/Kuala_Lumpur';

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE);
    }

    public static function isOpen(): bool
    {
        $now = self::now();
        return in_array($now->dayOfWeekIso, config('clinic.booking_days'), true)
            && $now->hour >= 8 && $now->hour < 23;
    }

    public static function nextOpening(): CarbonImmutable
    {
        $opening = self::now()->startOfDay()->setHour(8);
        if ($opening->lessThanOrEqualTo(self::now())) $opening = $opening->addDay();
        while (! in_array($opening->dayOfWeekIso, config('clinic.booking_days'), true)) {
            $opening = $opening->addDay();
        }
        return $opening;
    }

    public static function availableTimes(): array
    {
        if (! self::isOpen()) return [];
        $now = self::now();
        $earliest = $now->addMinutes(10);
        $closing = $now->startOfDay()->setHour(23);
        $slots = [];
        for ($time = $now->startOfDay()->setHour(8); $time->lessThan($closing); $time = $time->addMinutes(30)) {
            if ($time->greaterThan($earliest)) $slots[] = $time->format('H:i');
        }
        return $slots;
    }
}
