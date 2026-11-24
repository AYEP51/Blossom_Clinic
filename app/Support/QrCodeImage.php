<?php

namespace App\Support;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class QrCodeImage
{
    public static function render(string $text, int $size = 240): string
    {
        static $encodedImages = [];

        if (! isset($encodedImages[$text])) {
            $renderer = new ImageRenderer(new RendererStyle(320, 40), new SvgImageBackEnd());
            $svg = (new Writer($renderer))->writeString($text, 'ISO-8859-1', ErrorCorrectionLevel::Q());
            $encodedImages[$text] = base64_encode($svg);
        }

        $size = max(120, min(640, $size));
        $source = 'data:image/svg+xml;base64,' . $encodedImages[$text];

        return '<img class="qr-svg" src="' . e($source) . '" width="' . $size . '" height="' . $size
            . '" alt="Blossom Clinic booking QR code" loading="eager">';
    }
}