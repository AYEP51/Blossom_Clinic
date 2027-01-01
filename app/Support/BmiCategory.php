<?php

namespace App\Support;

final class BmiCategory
{
    /**
     * Classify a numeric BMI value using WHO adult cutoffs with high-contrast UI tokens.
     */
    public static function classify(null|float|int|string $bmi): ?array
    {
        if ($bmi === null || ! is_numeric($bmi)) {
            return null;
        }

        $value = (float) $bmi;
        if (! is_finite($value) || $value <= 0) {
            return null;
        }

        if ($value < 18.5) {
            return [
                'code' => 'underweight',
                'label' => 'Underweight',
                'short' => 'Underweight',
                'tone' => 'info',
                'class' => 'bmi-underweight',
            ];
        }

        if ($value < 25.0) {
            return [
                'code' => 'normal',
                'label' => 'Normal',
                'short' => 'Normal',
                'tone' => 'success',
                'class' => 'bmi-normal',
            ];
        }

        if ($value < 30.0) {
            return [
                'code' => 'overweight',
                'label' => 'Overweight',
                'short' => 'Overweight',
                'tone' => 'warning',
                'class' => 'bmi-overweight',
            ];
        }

        if ($value < 35.0) {
            return [
                'code' => 'obese_1',
                'label' => 'Obese (Class I)',
                'short' => 'Obese I',
                'tone' => 'orange',
                'class' => 'bmi-obese-1',
            ];
        }

        return [
            'code' => 'obese_2',
            'label' => 'Obese (Class II+)',
            'short' => 'Obese II+',
            'tone' => 'danger',
            'class' => 'bmi-obese-2',
        ];
    }
}
