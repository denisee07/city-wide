<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Turns a short string into a scannable QR code, as inline SVG.
 *
 * SVG is deliberate: it stays sharp at any print size, needs no GD or
 * ImageMagick extension, and the markup can be dropped straight into a Blade
 * view without an extra request or a temp file on disk.
 */
final class QrCode
{
    /** Modules of quiet zone around the code, as the QR spec requires. */
    private const MARGIN = 2;

    private function __construct()
    {
    }

    /**
     * Inline SVG for $data.
     *
     * The caller is responsible for passing it through {!! !!} — the output
     * comes from the encoder, never from user input.
     */
    public static function svg(string $data, int $size = 260): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle(max(80, $size), self::MARGIN),
            new SvgImageBackEnd(),
        );

        return (new Writer($renderer))->writeString($data);
    }
}
