<?php

namespace App\Support;

use App\Models\Appointment;
use Carbon\CarbonImmutable;

final class ClinicHours
{
    public const TIMEZONE = 'Asia/Kuala_Lumpur';

    public const SLOT_CAPACITY = 10;

    public const SLOT_WINDOWS = [
        '08:00-10:00' => ['start' => '08:00', 'end' => '10:00', 'label' => '8:00 AM – 10:00 AM'],
        '10:00-12:00' => ['start' => '10:00', 'end' => '12:00', 'label' => '10:00 AM – 12:00 PM'],
        '12:00-14:00' => ['start' => '12:00', 'end' => '14:00', 'label' => '12:00 PM – 2:00 PM'],
        '14:00-16:00' => ['start' => '14:00', 'end' => '16:00', 'label' => '2:00 PM – 4:00 PM'],
        '16:00-18:00' => ['start' => '16:00', 'end' => '18:00', 'label' => '4:00 PM – 6:00 PM'],
        '18:00-20:00' => ['start' => '18:00', 'end' => '20:00', 'label' => '6:00 PM – 8:00 PM'],
        '20:00-22:00' => ['start' => '20:00', 'end' => '22:00', 'label' => '8:00 PM – 10:00 PM'],
    ];

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE);
    }

    public static function isOpen(): bool
    {
        $now = self::now();
        return in_array($now->dayOfWeekIso, config('clinic.booking_days'), true)
            && $now->hour >= 8 && $now->hour < 22;
    }

    public static function isBookingOpen(): bool
    {
        return self::isOpen();
    }

    public static function isGraceWindow(): bool
    {
        $now = self::now();
        return in_array($now->dayOfWeekIso, config('clinic.booking_days'), true)
            && $now->hour === 22 && $now->minute < 30;
    }

    public static function isOperationsOpen(): bool
    {
        return self::isOpen() || self::isGraceWindow();
    }

    public static function isOutpatientBookingOpen(): bool
    {
        return self::isOpen();
    }

    public static function isAfterHoursCheckupOnly(): bool
    {
        return ! self::isOpen();
    }

    public static function isAfterHoursCompletionWindow(): bool
    {
        $now = self::now();
        return in_array($now->dayOfWeekIso, config('clinic.booking_days'), true)
            && $now->hour >= 22;
    }

    public static function nextOpenDate(): string
    {
        return self::nextOpening()->toDateString();
    }

    public static function nextOpening(): CarbonImmutable
    {
        $opening = self::now()->startOfDay()->setHour(8);
        if ($opening->lessThanOrEqualTo(self::now())) {
            $opening = $opening->addDay();
        }
        while (! in_array($opening->dayOfWeekIso, config('clinic.booking_days'), true)) {
            $opening = $opening->addDay();
        }
        return $opening;
    }

    public static function availableTimes(): array
    {
        if (! self::isOpen()) {
            return [];
        }
        $now = self::now();
        $earliest = $now->addMinutes(10);
        $closing = $now->startOfDay()->setHour(22);
        $slots = [];
        for ($time = $now->startOfDay()->setHour(8); $time->lessThan($closing); $time = $time->addMinutes(30)) {
            if ($time->greaterThan($earliest)) {
                $slots[] = $time->format('H:i');
            }
        }
        return $slots;
    }

    public static function slotWindows(): array
    {
        return self::SLOT_WINDOWS;
    }

    public static function windowForTime(string $time): ?string
    {
        $hhmm = substr(trim($time), 0, 5);
        foreach (self::SLOT_WINDOWS as $key => $meta) {
            if ($hhmm >= $meta['start'] && $hhmm < $meta['end']) {
                return $key;
            }
        }
        // Map 22:00..22:59 legacy slots into the final evening window
        if ($hhmm >= '22:00' && $hhmm < '23:00') {
            return '20:00-22:00';
        }
        return null;
    }

    public static function shortLabel(string $key): string
    {
        return match ($key) {
            '08:00-10:00' => '8–10 AM',
            '10:00-12:00' => '10–12 PM',
            '12:00-14:00' => '12–2 PM',
            '14:00-16:00' => '2–4 PM',
            '16:00-18:00' => '4–6 PM',
            '18:00-20:00' => '6–8 PM',
            '20:00-22:00' => '8–10 PM',
            default => self::SLOT_WINDOWS[$key]['label'] ?? $key,
        };
    }

    public static function slotWindowSummary(?string $date = null): array
    {
        $now = self::now();
        $targetDate = $date ?? $now->toDateString();
        $targetCarbon = CarbonImmutable::parse($targetDate, self::TIMEZONE);
        $isToday = $targetDate === $now->toDateString();
        $isFutureDate = $targetDate > $now->toDateString();
        $isBeforeTodayOpening = $isToday && $now->hour < 8;
        $isPastDate = $targetDate < $now->toDateString();
        $isSunday = $targetCarbon->isSunday();
        $clinicOpen = self::isOpen();

        $counts = Appointment::query()
            ->whereDate('appointment_date', $targetDate)
            ->where('appointment_status', '!=', 'cancelled')
            ->get(['slot_window', 'appointment_time'])
            ->countBy(fn ($row) => $row->slot_window ?: self::windowForTime(\Carbon\Carbon::parse($row->appointment_time)->format('H:i')));

        $summary = [];
        foreach (self::SLOT_WINDOWS as $key => $meta) {
            $booked = (int) ($counts[$key] ?? 0);
            $remaining = max(0, self::SLOT_CAPACITY - $booked);
            $windowEnd = CarbonImmutable::parse("{$targetDate} {$meta['end']}:00", self::TIMEZONE);
            $isPast = $isPastDate || ($isToday && $now->greaterThanOrEqualTo($windowEnd->subMinutes(10)));
            $isFull = $booked >= self::SLOT_CAPACITY;

            $summary[$key] = [
                'key' => $key,
                'start' => $meta['start'],
                'end' => $meta['end'],
                'label' => $meta['label'],
                'short_label' => self::shortLabel($key),
                'booked' => $booked,
                'remaining' => $remaining,
                'capacity' => self::SLOT_CAPACITY,
                'is_past' => $isPast,
                'is_full' => $isFull,
                'is_available' => ($isFutureDate || $isBeforeTodayOpening ? true : $clinicOpen) && ! $isSunday && ! $isPast && ! $isFull,
            ];
        }

        return $summary;
    }

    public static function availableSlotWindows(?string $date = null): array
    {
        return array_values(array_filter(
            self::slotWindowSummary($date),
            fn (array $window) => $window['is_available']
        ));
    }
}
