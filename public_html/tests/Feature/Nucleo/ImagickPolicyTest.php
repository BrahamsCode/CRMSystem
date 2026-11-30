<?php

/*
 * Política de ImageMagick (docker/policy.xml; revisión cruzada de operaciones de S4, #4). Solo corre donde esa
 * política está activa: el contenedor de desarrollo (docker-compose la monta) y la imagen de producción (Dockerfile).
 * Imagick lo usa PhotoAlbumUploader (mpa_albumUpdate.php, público): lee la foto subida y escribe JPEG.
 *
 * Con en-docker.sh (docker run sin la política montada) se salta. Para pasarla:
 *   docker run --rm -v <worktree>/docker/policy.xml:/etc/ImageMagick-7/policy.xml:ro … php artisan test --filter=ImagickPolicy
 */

const POLITICA_CRM = '/etc/ImageMagick-7/policy.xml';

beforeEach(function () {
    if (! extension_loaded('imagick')) {
        $this->markTestSkipped('Sin la extensión imagick.');
    }
    if (! is_readable(POLITICA_CRM) || ! str_contains((string) file_get_contents(POLITICA_CRM), 'Política de ImageMagick 7 del CRM')) {
        $this->markTestSkipped('La política del CRM (docker/policy.xml) no está montada en ' . POLITICA_CRM);
    }
});

/** Lee un blob con Imagick; devuelve null si lo lee o el mensaje del error */
function imagickLee(string $blob): ?string
{
    try {
        $image = new Imagick;
        $image->readImageBlob($blob);
        $image->clear();

        return null;
    } catch (ImagickException $e) {
        return $e->getMessage();
    }
}

function imagenGd(string $format): string
{
    $gd = imagecreatetruecolor(40, 30);
    imagefill($gd, 0, 0, imagecolorallocate($gd, 200, 50, 50));
    ob_start();
    match ($format) {
        'png' => imagepng($gd),
        'gif' => imagegif($gd),
        'bmp' => imagebmp($gd),
        default => imagejpeg($gd),
    };

    $blob = (string) ob_get_clean();

    // la GD del contenedor no trae WebP: se genera con Imagick (escribir WEBP está permitido)
    if ($format === 'webp') {
        $image = new Imagick;
        $image->readImageBlob($blob);
        $image->setImageFormat('webp');
        $blob = $image->getImageBlob();
    }

    return $blob;
}

it('lee las fotos que se suben (JPEG, PNG, GIF, WEBP y BMP) y escribe JPEG, como PhotoAlbumUploader', function () {
    foreach (['jpeg', 'png', 'gif', 'webp', 'bmp'] as $format) {
        $image = new Imagick;
        $image->readImageBlob(imagenGd($format));
        $image->setImageFormat('jpeg');
        $image->thumbnailImage(20, 0);

        expect(substr($image->getImageBlob(), 0, 2))->toBe("\xFF\xD8", $format);
    }
});

it('no lee SVG, MVG, MSL, text:, ephemeral: ni archivos con @, ni PostScript', function () {
    $bloqueados = [
        'svg' => '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"><image href="text:/etc/passwd"/></svg>',
        'mvg' => "push graphic-context\nviewbox 0 0 10 10\nimage over 0,0 0,0 'https://example.com/x.jpg'\npop graphic-context\n",
        'msl' => '<?xml version="1.0"?><image><read filename="/etc/passwd"/><write filename="/tmp/x.png"/></image>',
        'ps' => "%!PS-Adobe-3.0\n%%BoundingBox: 0 0 10 10\nshowpage\n",
    ];
    foreach ($bloqueados as $tipo => $blob) {
        expect(imagickLee($blob))->not->toBeNull($tipo);
    }

    foreach (['text:/etc/passwd', 'ephemeral:/tmp/nada.jpg', 'msl:/tmp/nada.msl', '@/etc/passwd', 'https://example.com/a.jpg'] as $ruta) {
        try {
            (new Imagick)->readImage($ruta);
            $leido = true;
        } catch (ImagickException) {
            $leido = false;
        }
        expect($leido)->toBeFalse($ruta);
    }
});

it('rechaza dimensiones desmesuradas sin reservar la memoria (bomba de descompresión)', function () {
    // Cabecera PNG de 20.000 × 20.000 en pocos bytes: supera width/height (12KP) y area (100MP)
    $ihdr = 'IHDR' . pack('NNCCCCC', 20000, 20000, 8, 2, 0, 0, 0);
    $png = "\x89PNG\r\n\x1a\n" . pack('N', 13) . $ihdr . pack('N', crc32($ihdr));

    expect(imagickLee($png))->not->toBeNull();
});
