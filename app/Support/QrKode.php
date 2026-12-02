<?php

namespace App\Support;

use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/** QR berisi kode pendaftaran, dipindai petugas saat check-in. */
final class QrKode
{
    /** SVG siap disisipkan ke HTML (tanpa deklarasi XML). */
    public static function svg(string $kode): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(200, 2), new SvgImageBackEnd));

        return trim((string) preg_replace('/^<\?xml[^>]*\?>/', '', $writer->writeString($kode)));
    }
}
