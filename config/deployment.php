<?php

return [
    'mode' => env('BLOSSOM_DEPLOYMENT_MODE', 'clinical'),
    // Set only the actual reverse-proxy addresses/CIDRs; never trust arbitrary clients.
    'trusted_proxies' => array_values(array_filter(array_map('trim', explode(',', env('TRUSTED_PROXIES', ''))))),
];
