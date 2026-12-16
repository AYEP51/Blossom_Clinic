<?php

namespace App\Support;

class ClinicProfile
{
    public static function details(): array
    {
        return config('clinic');
    }

    public static function mapEmbedUrl(): string
    {
        $address = self::details()['address'];
        $key = config('services.maps.embed_key');

        if (filled($key)) {
            return 'https://www.google.com/maps/embed/v1/place?' . http_build_query([
                'key' => $key,
                'q' => $address,
            ]);
        }

        return 'https://maps.google.com/maps?' . http_build_query([
            'q' => $address,
            't' => '',
            'z' => 15,
            'ie' => 'UTF8',
            'iwloc' => '',
            'output' => 'embed',
        ]);
    }

    public static function directionsUrl(): string
    {
        return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(self::details()['address']);
    }
}
