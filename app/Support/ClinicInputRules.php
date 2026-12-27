<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

class ClinicInputRules
{
    public static function fullName(): array
    {
        // Two or more name parts; letters, spaces, apostrophes, hyphens and titles such as "Dr.".
        return ['string', 'max:120', "regex:/^[\p{L}][\p{L}.'-]*(?: [\p{L}][\p{L}.'-]*)+$/u"];
    }

    public static function displayName(): array
    {
        // Short website display name: letters and single spaces only (no numbers or symbols).
        return ['nullable', 'string', 'min:2', 'max:40', 'regex:/^[A-Za-z]+(?: [A-Za-z]+)*$/'];
    }

    public static function myKad(): array
    {
        // Accepts Malaysian MyKad formatted XXXXXX-XX-XXXX or raw 12 digits XXXXXXXXXXXX, verifying valid YYMMDD month/day.
        return [
            'string',
            function (string $attribute, mixed $value, \Closure $fail): void {
                $raw = trim((string) $value);
                if (! preg_match('/^(?:\d{6}-\d{2}-\d{4}|\d{12})$/', $raw)) {
                    $fail('Enter a valid Malaysian IC number in format XXXXXX-XX-XXXX (e.g. 990514-10-5432).');
                    return;
                }
                $digits = str_replace('-', '', $raw);
                $month = (int) substr($digits, 2, 2);
                $day = (int) substr($digits, 4, 2);
                if ($month < 1 || $month > 12 || $day < 1 || $day > 31) {
                    $fail('Enter a valid Malaysian IC birth date (format XXXXXX-XX-XXXX, e.g. 990514-10-5432).');
                }
            },
        ];
    }

    public static function phone(): array
    {
        // Accepts Malaysian mobile formatted 01X-XXXXXXX / 01X-XXXXXXXX or raw digits 01XXXXXXXX(X).
        return ['string', 'regex:/^01[0-9]-?[0-9]{7,8}$/'];
    }

    public static function address(): array
    {
        return ['nullable', 'string', 'min:10', 'max:255', 'regex:/^(?=.*[A-Za-z])[A-Za-z0-9\s,.\-\/#()]+$/'];
    }

    public static function phoneForUpdate(?string $submitted, ?string $current): array
    {
        $cleanSub = str_replace('-', '', (string) $submitted);
        $cleanCur = str_replace('-', '', (string) $current);
        return $cleanSub === $cleanCur ? ['string'] : self::phone();
    }

    public static function normalizeDigits(string $value): string
    {
        return preg_replace('/\D+/', '', $value) ?? '';
    }

    public static function formatMyKad(string $value): string
    {
        $d = self::normalizeDigits($value);
        if (strlen($d) !== 12) {
            return trim($value);
        }
        return substr($d, 0, 6) . '-' . substr($d, 6, 2) . '-' . substr($d, 8, 4);
    }

    public static function formatPhone(string $value): string
    {
        $d = self::normalizeDigits($value);
        if (strlen($d) >= 10 && strlen($d) <= 11 && str_starts_with($d, '01')) {
            return substr($d, 0, 3) . '-' . substr($d, 3);
        }
        return trim($value);
    }

    public static function password(): Password
    {
        return Password::min(8)->mixedCase()->numbers()->symbols();
    }

    public static function messages(): array
    {
        return [
            'name.regex' => 'Enter your full name as on IC using letters and spaces only (e.g. Ahmad Amirul bin Ismail).',
            'patient_name.regex' => 'Enter the patient full name as on IC using letters and spaces only.',
            'doctor_name.regex' => 'Enter the doctor full name using letters and spaces only.',
            'admin_name.regex' => 'Enter the admin full name using letters and spaces only.',
            'display_name.regex' => 'Display name may contain letters and spaces only (no numbers or symbols, e.g. Sarah).',
            'display_name.min' => 'Display name must be at least 2 letters.',
            'ic_number.digits' => 'Enter a valid Malaysian IC number in format XXXXXX-XX-XXXX (e.g. 990514-10-5432).',
            'phone_number.regex' => 'Enter a valid Malaysian mobile number in format 01X-XXXXXXX (e.g. 012-3456789).',
            'address.min' => 'Enter a complete address (e.g. No. 12, Jalan Bunga Raya 3, 43000 Kajang, Selangor).',
            'address.regex' => 'Enter a valid street address containing letters, numbers, and standard punctuation.',
            'current_password.current_password' => 'Current password is incorrect.',
            'current_password.required' => 'Please enter your current password.',
            'password.min' => 'New password must be at least 8 characters and include at least 1 uppercase letter, 1 lowercase letter, 1 number, and 1 symbol.',
            'password.confirmed' => 'Confirm new password does not match.',
        ];
    }
}
