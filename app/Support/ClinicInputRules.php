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

    public static function myKad(): array
    {
        return ['string', 'digits:12'];
    }

    public static function phone(): array
    {
        // Malaysian mobile numbers in local format, with no spaces or punctuation.
        return ['string', 'regex:/^01[0-9]{8,9}$/'];
    }

    public static function phoneForUpdate(?string $submitted, ?string $current): array
    {
        return $submitted === $current ? ['string'] : self::phone();
    }

    public static function password(): Password
    {
        return Password::min(10)->letters()->numbers()->symbols();
    }

    public static function messages(): array
    {
        return [
            'name.regex' => 'Enter your full name using letters and spaces, without numbers.',
            'patient_name.regex' => 'Enter the patient full name using letters and spaces, without numbers.',
            'doctor_name.regex' => 'Enter the doctor full name using letters and spaces, without numbers.',
            'admin_name.regex' => 'Enter the admin full name using letters and spaces, without numbers.',
            'ic_number.digits' => 'Enter the 12 digits of your new IC without hyphens.',
            'phone_number.regex' => 'Enter a Malaysian mobile number using digits only, for example 0123456789.',
        ];
    }
}
