<?php

use App\Models\Terminales\SignageDisplay;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../../Terminales/helpers.php';

/*
 * Revisión cruzada de seguridad de contenido, terminales y señalización (S5, 2026-11-30):
 * Doc/qa/revision-cruzada-contenido.md. Cada prueba describe el comportamiento que se propone y hoy falla.
 * Van saltadas: #1 es contrato del reproductor (solo si Japón decide cerrarlo) y #2, una propuesta.
 * Para ver que fallan: poner REVISION_CRUZADA_CONTENIDO_PENDIENTE a false.
 */
const REVISION_CRUZADA_CONTENIDO_PENDIENTE = true;

// #1: arreglado por S4 (2026-11-30): la prueba está en tests/Feature/Senalizacion/CouponPrintTest.php («revisión cruzada #1»).
// #2: S0 decidió dejar el ▲▼ en GET por paridad (riesgo bajo, solo reordena): esta prueba describe la propuesta y sigue saltada.

it('#2 電子看板: el ▲▼ no cambia el orden con un GET (sin token CSRF)', function () {
    s4Login();
    foreach ([51 => 1, 52 => 2] as $cd => $rank) {
        SignageDisplay::create(['cd' => $cd, 'tb_shop_cd' => 1, 'name' => "D{$cd}", 'disp_flg' => '1', 'rank' => $rank, 'update_date' => '1000']);
    }

    // Un enlace en otra web que el personal abre con la sesión iniciada
    $this->get(route('admin.terminales.signage-displays.sort', ['thisCd' => 52, 'thisRow' => 2, 'kind' => 'up']));

    expect(SignageDisplay::query()->orderBy('rank')->pluck('cd')->all())->toBe([51, 52]);
})->skip(REVISION_CRUZADA_CONTENIDO_PENDIENTE, 'Hallazgo #2 (S4 y S5, propuesta): ▲▼ por POST con CSRF');
