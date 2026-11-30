<?php

namespace App\Services\Promotions;

use Illuminate\Http\UploadedFile;

/**
 * Endurecimiento de las subidas de promoción (お知らせメール, クーポン, 新着情報): el legacy guardaba cualquier archivo
 * con la extensión que pedía el JS. Aquí solo pasan imágenes reales (JPEG, GIF, PNG) y, donde el legacy lo usaba,
 * SWF; con tamaño máximo. El nombre del archivo lo sigue generando el servidor.
 */
class UploadGuard
{
    /** 10 MB: más que cualquier imagen de correo o de cartel normal */
    public const MAX_BYTES = 10 * 1024 * 1024;

    private const IMAGE_TYPES = [IMAGETYPE_JPEG, IMAGETYPE_GIF, IMAGETYPE_PNG];

    public static function allows(?UploadedFile $file, bool $allowSwf = false): bool
    {
        if (! $file || ! $file->isValid() || $file->getSize() > self::MAX_BYTES) {
            return false;
        }
        $path = (string) $file->getRealPath();
        $info = @getimagesize($path);
        if ($info !== false && in_array($info[2], self::IMAGE_TYPES, true)) {
            return true;
        }

        return $allowSwf && in_array((string) @file_get_contents($path, false, null, 0, 3), ['FWS', 'CWS', 'ZWS'], true);
    }
}
