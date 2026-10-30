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

        $latitude = (float) config('clinic.latitude');
        $longitude = (float) config('clinic.longitude');
        $bbox = implode(',', [
            number_format($longitude - 0.025, 4, '.', ''),
            number_format($latitude - 0.025, 4, '.', ''),
            number_format($longitude + 0.025, 4, '.', ''),
            number_format($latitude + 0.025, 4, '.', ''),
        ]);

        return 'https://www.openstreetmap.org/export/embed.html?bbox=' . rawurlencode($bbox)
            . '&layer=mapnik&marker=' . rawurlencode($latitude . ',' . $longitude);
    }

    public static function directionsUrl(): string
    {
        return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(self::details()['address']);
    }
}
