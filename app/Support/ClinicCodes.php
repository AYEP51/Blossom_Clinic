<?php

namespace App\Support;

use App\Models\ClinicQueue;
use App\Models\PatientQrCode;
use Illuminate\Support\Str;

class ClinicCodes
{
    public static function activeSlotKey(string $date, string $time): string
    {
        return $date . ' ' . \Carbon\Carbon::parse($time)->format('H:i:s');
    }

    public static function uniqueQrCode(string $prefix): string
    {
        do {
            // The random value is a private booking token, not a patient ID.
            // Existing shorter tokens remain valid until their bookings expire.
            $code = $prefix . '-' . Str::upper(Str::random(24));
        } while (PatientQrCode::where('qr_code', $code)->exists());

        return $code;
    }

    public static function queuePrefix(string $serviceType = 'outpatient'): string
    {
        return $serviceType === 'medical_checkup' ? 'B' : 'A';
    }

    public static function formatQueueNumber(?string $queueNumber, string $serviceType = 'outpatient'): ?string
    {
        if ($queueNumber === null) {
            return null;
        }

        $trimmed = trim($queueNumber);
        if ($trimmed === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $trimmed);
        if ($digits === '') {
            return strtoupper($trimmed);
        }

        $number = (int) $digits;
        $padded = $number > 0 ? str_pad((string) $number, 3, '0', STR_PAD_LEFT) : $digits;

        return self::queuePrefix($serviceType) . $padded;
    }

    public static function nextQueueNumber(string $serviceType = 'outpatient'): string
    {
        $prefix = self::queuePrefix($serviceType);
        $maxNumber = ClinicQueue::whereDate('check_in_time', today())
            ->whereNotNull('queue_number')
            ->where('queue_number', 'like', $prefix . '%')
            ->pluck('queue_number')
            ->map(fn ($number) => (int) preg_replace('/\D+/', '', $number))
            ->max() ?? 0;

        return $prefix . str_pad((string) ($maxNumber + 1), 3, '0', STR_PAD_LEFT);
    }
}
