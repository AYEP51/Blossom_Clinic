<?php

$trusted = trim((string) env('TRUSTED_PROXIES', ''));

return [
    'mode' => env('BLOSSOM_DEPLOYMENT_MODE', 'clinical'),
    // Accept '*' explicitly for managed PaaS (e.g. Laravel Cloud) whose proxy IPs rotate,
    // or a comma-separated list of exact proxy addresses/CIDRs.
    'trusted_proxies' => $trusted === '*'
        ? '*'
        : array_values(array_filter(array_map('trim', explode(',', $trusted)))),
];
