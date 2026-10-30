<?php

namespace App\Support;

class QrCodeImage
{
    public static function render(string $text, int $size = 240): string
    {
        $src = 'https://api.qrserver.com/v1/create-qr-code/?' . http_build_query([
            'data' => $text,
            'size' => $size . 'x' . $size,
            'format' => 'png',
            'ecc' => 'Q',
            'qzone' => 4,
            'charset-source' => 'ISO-8859-1',
            'charset-target' => 'ISO-8859-1',
        ]);

        return '<img class="qr-svg" src="' . e($src) . '" width="' . $size . '" height="' . $size
            . '" alt="Blossom Clinic booking QR code" referrerpolicy="no-referrer" loading="eager">';
    }
}
