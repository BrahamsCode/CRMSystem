<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/../helpers.php';
require_once __DIR__.'/../../Promotions/push_helpers.php';

/*
 * Revisión cruzada de seguridad de 販売促進管理 (S5, 2026-11-30): Doc/qa/revision-cruzada-promocion.md.
 * Cada prueba describe el comportamiento CORRECTO y hoy falla. Van saltadas para no romper la suite: el dueño
 * (S2 o S4) quita el skip al arreglar su fila. Para ver que fallan: poner REVISION_CRUZADA_PENDIENTE a false.
 */
const REVISION_CRUZADA_PENDIENTE = true;

/** Dos tiendas y un empleado de la tienda 1 que no es master (sin tb_kengen: todos los permisos), con sesión */
function revisionDosTiendas(): void
{
    seedNucleo();
    DB::table('tb_shop')->insert(['cd' => 2, 'master_cd' => 1, 'kaishamei' => '支店', 'disp_flg' => '1']);
    staffUser(2, ['office_cd' => 1, 'shop_cd' => 1, 'login_id' => 'tienda1', 'login_pass' => 'secreto2', 'name' => '店長']);
}

// ── プッシュ通知 (S4) ────────────────────────────────────────────────────────────
// #1 y #2: arreglados por S4 (2026-11-30); sus pruebas están en tests/Feature/Promotions/PushReportsTest.php
// («revisión cruzada #1/#2»).

// ── スタンプ (S2): #3–#6 arreglados; sus pruebas están en tests/Feature/Promotions/StampSeguridadTest.php

