<?php

namespace App\Services\Integraciones\Mpa;

use App\Services\Nucleo\Hatuban;
use App\Services\Operaciones\ImageLimit;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Foto subida desde la app al álbum del socio (api/mpa_albumUpdate.php): fila en tb_photo_album
 * (hatuban 'tb_photo_album') y archivos en hp/uploads/c1/photoalbum/<cd>/ del disco public:
 * 0_moto.<ext> (original; si no es jpg, también 0_moto.jpg) y 0_l / 0_m / 0_s / 0_ss.jpg con los tamaños
 * del `convert -resize` del legacy. Imagick en lugar de system('convert').
 *
 * Endurecimiento (2026-11-30, revisión cruzada del núcleo #1). La URL es pública y el legacy guardaba el
 * original tal cual con la extensión del cliente: un HTML llamado foto.jpg quedaba servido en el dominio del CRM.
 * Ahora:
 * - El contenido debe ser una imagen real. El tipo sale de los bytes (finfo) antes de pasarlo a Imagick, que
 *   después la decodifica. El tope de píxeles (ImageLimit) se comprueba leyendo solo la cabecera.
 * - Nada se guarda tal cual: todo se recodifica sin metadatos (EXIF, GPS).
 * - 0_moto lleva la extensión del tipo detectado (jpg, png o gif). De los otros formatos que el legacy aceptaba
 *   (webp, heic, tiff, bmp: fotos de móvil) solo queda 0_moto.jpg, que es el que se lee.
 * - Si no es una imagen, el controlador responde el mismo err2 que el legacy ante una subida inválida.
 */
class PhotoAlbumUploader
{
    /** A dónde vuelve la app (URL fija en el legacy) */
    public const RETURN_URL = 'http://b-develop.g-api.net/api/mpa/myAlbumPage';

    public const EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'heic', 'heif', 'tif', 'tiff'];

    /** Sufijo => geometría de ImageMagick ('480x>' = ancho máx. 480; '150x150' = cabe en la caja) */
    public const SIZES = ['l' => '480x>', 'm' => '240x>', 's' => '150x150', 'ss' => '75x75'];

    /** Tipo real (finfo) admitido => formato de Imagick */
    public const MIME_FORMATS = [
        'image/jpeg' => 'JPEG', 'image/png' => 'PNG', 'image/gif' => 'GIF', 'image/webp' => 'WEBP',
        'image/heic' => 'HEIC', 'image/heif' => 'HEIC', 'image/tiff' => 'TIFF', 'image/bmp' => 'BMP', 'image/x-ms-bmp' => 'BMP',
    ];

    /** Formatos que también se guardan como original 0_moto.<ext> (recodificado) */
    public const STORED_EXTENSIONS = ['JPEG' => 'jpg', 'PNG' => 'png', 'GIF' => 'gif'];

    public function __construct(private readonly Hatuban $hatuban)
    {
    }

    /** Extensión del nombre en la lista del legacy (si no, err2) */
    public function accepts(UploadedFile $file): bool
    {
        $name = (string) $file->getClientOriginalName();

        return mb_strlen($name) > 0 && in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), self::EXTENSIONS, true);
    }

    /**
     * La subida como imagen decodificada, o null si no es una imagen real de un formato admitido (o es enorme).
     * El tipo sale de los bytes (finfo), nunca del nombre: a Imagick no le llega texto, SVG ni MVG.
     */
    public function decode(UploadedFile $file): ?\Imagick
    {
        $path = (string) $file->getRealPath();
        $mime = $path !== '' && is_file($path) ? (string) (new \finfo(FILEINFO_MIME_TYPE))->file($path) : '';
        $format = self::MIME_FORMATS[$mime] ?? null;
        if ($format === null) {
            return null;
        }

        try {
            $bytes = (string) file_get_contents($path);
            $probe = new \Imagick;
            $probe->setFormat($format);
            $probe->pingImageBlob($bytes);
            $pixels = $probe->getImageWidth() * $probe->getImageHeight();
            if ($pixels < 1 || $pixels > ImageLimit::MAX_PIXELS) {
                return null;
            }

            $image = new \Imagick;
            $image->setFormat($format);
            $image->readImageBlob($bytes);

            return $image->getNumberImages() > 0 ? $image : null;
        } catch (\ImagickException) {
            return null;
        }
    }

    /** Crea la fila y las imágenes; devuelve el cd de tb_photo_album */
    public function store(string $customerId, string $comment, \Imagick $image): int
    {
        $cd = DB::transaction(function () use ($customerId, $comment) {
            // Sin contador: cd 1 y kazu = 2, como el legacy
            $cd = $this->hatuban->next('tb_photo_album');

            $now = time();
            DB::table('tb_photo_album')->insert([
                'cd' => $cd,
                'tb_customer_cd' => DB::table('tb_customer')->where('id', $customerId)->limit(1)->value('cd'),
                // htmlspecialchars(addslashes()) dentro de E'...': en la BD queda solo el htmlspecialchars
                'comment' => htmlspecialchars($comment, ENT_COMPAT | ENT_HTML401),
                'disp_date' => (string) strtotime(date('Y/m/d')),
                'pic_flg' => '1',
                'disp_flg' => '1',
                'hyouji_flg' => '1',
                'touroku_date' => $now,
                'update_date' => $now,
            ]);

            return $cd;
        });

        $this->storeImages($cd, $image);

        return $cd;
    }

    private function storeImages(int $cd, \Imagick $image): void
    {
        $disk = Storage::disk('public');
        $dir = "hp/uploads/c1/photoalbum/{$cd}";
        $format = strtoupper($image->getImageFormat());

        try {
            // Sin metadatos (EXIF, GPS, comentarios) y siempre recodificada: ningún byte del cliente se sirve tal cual
            $image->stripImage();
            if (isset(self::STORED_EXTENSIONS[$format])) {
                $disk->put("{$dir}/0_moto.".self::STORED_EXTENSIONS[$format], $image->getImagesBlob());
            }

            // Primer fotograma en JPEG (GIF animados, HEIC con varias imágenes)
            $image->setIteratorIndex(0);
            $jpeg = $image->getImage();
            $jpeg->stripImage();
            // También el formato del wand: el que se fijó para leer (setFormat) manda sobre el de la imagen
            $jpeg->setFormat('jpeg');
            $jpeg->setImageFormat('jpeg');
            if ($format !== 'JPEG') {
                $disk->put("{$dir}/0_moto.jpg", $jpeg->getImageBlob());
            }
            foreach (self::SIZES as $suffix => $geometry) {
                $copy = clone $jpeg;
                [$width, $height] = array_map('intval', explode('x', rtrim($geometry, '>')));
                if (! str_ends_with($geometry, '>')) {
                    $copy->thumbnailImage($width, $height, true);
                } elseif ($copy->getImageWidth() > $width) {
                    $copy->thumbnailImage($width, 0);
                }
                $disk->put("{$dir}/0_{$suffix}.jpg", $copy->getImageBlob());
            }
        } catch (\ImagickException $e) {
            Log::warning('mpa_albumUpdate: no se pudieron generar los tamaños', ['cd' => $cd, 'error' => $e->getMessage()]);
        }
    }
}
