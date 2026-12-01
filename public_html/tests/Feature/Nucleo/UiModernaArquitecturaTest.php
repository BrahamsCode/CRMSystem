<?php

use Illuminate\Support\Facades\File;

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
const MODULOS_MIGRADOS = ['nucleo', 'terminales', 'mypage', 'senalizacion'];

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
