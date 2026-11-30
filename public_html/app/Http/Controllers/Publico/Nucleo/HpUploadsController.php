<?php

namespace App\Http\Controllers\Publico\Nucleo;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Archivos subidos del legacy en su URL original `/hp/uploads/<ruta>` (fotos, imágenes de mypage,
 * productos…): se guardan en el disco `public` de Storage con la misma ruta relativa `hp/uploads/<ruta>`.
 * Las rutas específicas de un módulo bajo /hp/uploads/ se registran antes y tienen prioridad.
 *
 * Seguridad (endurecimiento; revisión cruzada de S4, #1): hay subidas públicas que guardan el original tal cual,
 * así que el tipo nunca sale del contenido. Las extensiones de SAFE_TYPES se sirven con su tipo fijo; todo lo
 * demás, o un archivo cuyo contenido no cuadra con su extensión (un .jpg que es HTML), va con
 * `Content-Security-Policy: sandbox`, que no deja ejecutar scripts en el dominio del CRM. Siempre `nosniff`.
 */
class HpUploadsController extends Controller
{
    /** Extensión → tipo con el que se sirve (imagen rasterizada, vídeo, audio, PDF, CSS y JS) */
    public const SAFE_TYPES = [
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'jpe' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif',
        'webp' => 'image/webp', 'bmp' => 'image/bmp', 'ico' => 'image/x-icon',
        'mp4' => 'video/mp4', 'm4v' => 'video/mp4', 'webm' => 'video/webm', 'mov' => 'video/quicktime', 'ogv' => 'video/ogg',
        'mp3' => 'audio/mpeg', 'm4a' => 'audio/mp4', 'wav' => 'audio/wav', 'ogg' => 'audio/ogg', 'aac' => 'audio/aac',
        'pdf' => 'application/pdf',
        'css' => 'text/css; charset=utf-8', 'js' => 'text/javascript; charset=utf-8',
    ];

    public function __invoke(string $path): StreamedResponse
    {
        $relative = 'hp/uploads/' . $path;
        $disk = Storage::disk('public');
        abort_if(str_contains($path, '..') || ! $disk->fileExists($relative), 404);

        $type = self::SAFE_TYPES[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;
        $detected = strtolower((string) $disk->mimeType($relative));

        $response = $disk->response($relative, null, ['Cache-Control' => 'public, max-age=3600', 'X-Content-Type-Options' => 'nosniff']);
        if ($type !== null) {
            $response->headers->set('Content-Type', $type);
        }
        if ($type === null || ! self::contentMatches($type, $detected)) {
            $response->headers->set('Content-Security-Policy', 'sandbox');
        }

        return $response;
    }

    /**
     * El contenido detectado cuadra con el tipo de la extensión: misma familia (image/ salvo SVG, video/ o audio/
     * —un .m4a puede detectarse como video/mp4—, PDF), y para CSS/JS texto plano o su tipo. Si no cuadra se añade
     * el sandbox: en una imagen o un vídeo real no cambia nada de cómo se ve.
     */
    public static function contentMatches(string $type, string $detected): bool
    {
        $family = strstr($type, '/', true);

        return match (true) {
            $detected === '' || str_contains($detected, 'html') || str_contains($detected, 'xml') || str_contains($detected, 'svg') => false,
            $family === 'image' => str_starts_with($detected, 'image/'),
            $family === 'video', $family === 'audio' => str_starts_with($detected, 'video/') || str_starts_with($detected, 'audio/'),
            $type === 'application/pdf' => $detected === 'application/pdf',
            default => str_starts_with($detected, 'text/') || str_contains($detected, 'javascript') || str_contains($detected, 'css'),
        };
    }
}
