<?php

return [
    'allow_demo_seeding' => env('BLOSSOM_ALLOW_DEMO_SEEDING', false),
    'name' => env('BLOSSOM_CLINIC_NAME', 'Blossom Clinic'),
    'tagline' => env('BLOSSOM_CLINIC_TAGLINE', 'Bloom with love, Heal with heart'),
    'phone' => env('BLOSSOM_CLINIC_PHONE', '03-7788 1200'),
    'email' => env('BLOSSOM_CLINIC_EMAIL', 'hello@blossomclinic.test'),
    'address' => env('BLOSSOM_CLINIC_ADDRESS', 'No. 18, Jalan Blossom, Seksyen 7, 40000 Shah Alam, Selangor'),
    'locality' => env('BLOSSOM_CLINIC_LOCALITY', 'Seksyen 7 · Shah Alam'),
    'hours' => env('BLOSSOM_CLINIC_HOURS', 'Monday - Saturday, 08:00 - 23:30'),
    'booking_days' => [1, 2, 3, 4, 5, 6],
    'latitude' => (float) env('BLOSSOM_CLINIC_LATITUDE', 3.0650),
    'longitude' => (float) env('BLOSSOM_CLINIC_LONGITUDE', 101.5350),
    'services' => [
        [
            'name' => 'General consultation',
            'duration' => 'Around 20 minutes',
            'description' => 'A considered review of your symptoms, diagnosis, and treatment options.',
            'icon' => 'stethoscope',
        ],
        [
            'name' => 'Symptom pre-check',
            'duration' => 'Before your visit',
            'description' => 'Share what is bothering you before you arrive so your care team is prepared.',
            'icon' => 'clipboard-check',
        ],
        [
            'name' => 'Follow-up review',
            'duration' => 'By appointment',
            'description' => 'Continue your care with a review of your recovery and previous clinical notes.',
            'icon' => 'heart-pulse',
        ],
        [
            'name' => 'Medicine collection',
            'duration' => 'After consultation',
            'description' => 'Pay your consultation invoice, then collect any prescribed medicine.',
            'icon' => 'pill',
        ],
    ],
];
