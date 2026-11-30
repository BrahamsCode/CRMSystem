<?php

namespace App\Services\Operaciones;

/**
 * Tope de píxeles antes de decodificar una subida con GD. GD carga la imagen entera en memoria (≈ 4 bytes por
 * píxel), así que un archivo pequeño con dimensiones enormes (p. ej. un PNG de 30000×30000) agotaría el
 * memory_limit. getimagesize() lee solo la cabecera. El legacy usaba `convert` en otro proceso y no tenía el
 * problema en PHP; 40 Mpx cubren de sobra las fotos de móvil y de cámara.
 */
final class ImageLimit
{
    public const MAX_PIXELS = 40_000_000;

    /** ¿Se puede decodificar sin pasar del tope? false si no es una imagen que getimagesize reconozca */
    public static function fits(string $path): bool
    {
        $size = @getimagesize($path);

        return $size !== false && $size[0] > 0 && $size[1] > 0 && $size[0] * $size[1] <= self::MAX_PIXELS;
    }
}
