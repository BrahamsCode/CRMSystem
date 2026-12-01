<?php

use Illuminate\Support\Facades\File;
use IlluminateSupportStr;

/*
 * Prueba de arquitectura de la fase de UI moderna (Doc/planificacion/fase-ui-moderna.md, paso 0 punto 7;
 * Doc/contratos/UI-MODERNA.md §7).
 *
 * 1. El layout moderno, el layout simple y los componentes x-ui.* no cargan CSS del legacy (/system/css/).
 * 2. Ninguna vista de un módulo ya migrado enlaza /system/css/. La regla se activa por módulo al cerrar su tanda del
 *    paso 1: quien cierra un módulo lo añade a MODULOS_MIGRADOS (hoy lo incumplen, p. ej., push_new y
 *    anketo_answer_analyze de promocion, que S3 arregla en el paso 1).
 */

// Carpetas de resources/views/admin/ que ya pasaron el paso 1 (o que nunca enlazaron CSS del legacy)
const MODULOS_MIGRADOS = ['nucleo', 'terminales', 'operaciones', 'promocion', 'mypage', 'senalizacion'];

// Cualquier forma de enlazar un CSS del legacy: /system/css/…, asset('legacy/system/css/…')
const CSS_LEGACY = '#(/system/css/|legacy/system/css/)#';

function vistasCon(string $patron, string ...$rutas): array
{
    return collect($rutas)
        ->flatMap(fn ($ruta) => is_dir($ruta) ? File::allFiles($ruta) : (is_file($ruta) ? [new SplFileInfo($ruta)] : []))
        ->filter(fn ($f) => str_ends_with($f->getFilename(), '.blade.php') && preg_match($patron, file_get_contents($f->getPathname())))
        ->map(fn ($f) => str_replace(resource_path('views') . DIRECTORY_SEPARATOR, '', $f->getPathname()))
        ->values()->all();
}

it('el layout moderno, el simple y los componentes no cargan CSS del legacy', function () {
    expect(vistasCon(
        CSS_LEGACY,
        resource_path('views/layouts/moderna'),
        resource_path('views/layouts/moderno-simple.blade.php'),
        resource_path('views/components/ui'),
    ))->toBe([]);

    // La cara moderna de layouts.legacy y legacy-popup pasa por layouts/moderna (el clásico queda aparte)
    expect(File::get(resource_path('views/layouts/legacy.blade.php')))->toContain("@include('layouts.moderna.panel')")
        ->and(File::get(resource_path('views/layouts/legacy-popup.blade.php')))->toContain("@include('layouts.moderna.popup')");
});

it('ninguna vista de un módulo migrado enlaza /system/css/', function (string $modulo) {
    expect(vistasCon(CSS_LEGACY, resource_path("views/admin/$modulo")))->toBe([]);
})->with(MODULOS_MIGRADOS);

it('los componentes x-ui.* no llevan colores sueltos: usan los tokens --crm-*', function () {
    // #rgb/#rrggbb o rgb(...) escritos en una vista de componentes o del layout moderno
    expect(vistasCon('/#(?:[0-9a-fA-F]{6}|[0-9a-fA-F]{3})\b|rgba?\(/', resource_path('views/components/ui'), resource_path('views/layouts/moderna')))
        ->toBe([]);
});

it('ninguna vista pasa {{ }} a un prop de x-ui.*: Blade lo escapa y el componente lo vuelve a escapar', function () {
    // Props declarados en @props de cada componente (en camelCase, como los recibe la vista)
    $props = collect(File::files(resource_path('views/components/ui')))
        ->mapWithKeys(function ($f) {
            preg_match('/@props\(\[(.*?)\]\)/s', $f->getContents(), $m);
            preg_match_all("/'([A-Za-z]+)'(?:\s*=>)?/", $m[1] ?? '', $n);

            return [str_replace('.blade.php', '', $f->getFilename()) => $n[1]];
        });

    // <x-ui.button href="{{ $url }}"> → & sale como &amp;amp;. Se escribe :href="$url" (los atributos que no son props
    // pasan por $attributes y se escapan una sola vez: onclick="f({{ $n }})" está bien)
    $malas = [];
    foreach (['admin', 'layouts', 'components'] as $carpeta) {
        foreach (File::allFiles(resource_path("views/$carpeta")) as $f) {
            preg_match_all('/<x-ui\.([a-z-]+)((?:\s+[^\s=>"\']+(?:="[^"]*")?)*)\s*\/?>/', $f->getContents(), $tags, PREG_SET_ORDER);
            foreach ($tags as [$tag, $componente, $atributos]) {
                preg_match_all('/\s([a-z][a-z-]*)="([^"]*)"/', $atributos, $pares, PREG_SET_ORDER);
                foreach ($pares as [, $nombre, $valor]) {
                    if (str_contains($valor, '{{') && in_array(Str::camel($nombre), $props[$componente] ?? [], true)) {
                        $malas[] = $f->getRelativePathname() . ": x-ui.$componente $nombre";
                    }
                }
            }
        }
    }

    expect($malas)->toBe([]);
});

it('app.css importa el CSS de cada módulo en su orden fijo, entre paginas.css y puente.css', function () {
    $orden = ['paginas', 'clientes', 'reservas', 'ventas', 'promocion', 'mypage', 'contenido', 'operaciones', 'nucleo', 'puente'];
    preg_match_all("#@import '\./ui/([a-z]+)\.css';#", File::get(resource_path('css/app.css')), $m);

    expect(array_values(array_intersect($m[1], $orden)))->toBe($orden);
    foreach ($orden as $modulo) {
        expect(resource_path("css/ui/$modulo.css"))->toBeFile();
    }
});

it('ninguna vista carga el calendario YUI del legacy (YahhoCal.js, js/cal/, calendar.css): window.YahhoCal lo da resources/js/ui/fecha.js', function () {
    expect(vistasCon('#js/cal/|system/css/calendar\.css#', resource_path('views')))->toBe([]);

    // El adaptador conserva la API que llaman las vistas (format1 → format.padZero + render) y el formato 2009/12/01
    $fecha = File::get(resource_path('js/ui/fecha.js'));
    expect(File::get(resource_path('js/app.js')))->toContain("import './ui/fecha'")
        ->and($fecha)->toContain("format: { delimiter: '/', padZero: false }")
        ->and($fecha)->toContain('render(inputId, monthId, dateId, insertId)')
        ->and($fecha)->toContain('window.YahhoCal = createYahhoCal()');
    foreach (['admin/clientes/kartes/form', 'admin/clientes/photos/form', 'admin/reservas/simple/form'] as $vista) {
        expect(File::get(resource_path("views/$vista.blade.php")))->toContain('onclick="format1(this.id);"')->toContain('YahhoCal.render(id);');
    }
});
