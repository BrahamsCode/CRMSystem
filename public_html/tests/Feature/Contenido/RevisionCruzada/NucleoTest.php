<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/../../Nucleo/helpers.php';

/*
 * Revisión cruzada de seguridad del núcleo (S4, 2026-11-30): Doc/qa/revision-cruzada-nucleo.md.
 * Cada prueba describe el comportamiento que se propone y hoy falla. Van saltadas: el dueño (S1, o S5 en #1b)
 * quita el skip al arreglar su fila. Para ver que fallan: poner REVISION_CRUZADA_NUCLEO_PENDIENTE a false.
 */
const REVISION_CRUZADA_NUCLEO_PENDIENTE = true;

it('#1 /hp/uploads: un .jpg que en realidad es HTML no se sirve como documento activo en el dominio del CRM', function () {
    Storage::fake('public');
    // Lo que deja mpa_albumUpdate.php (público) como 0_moto.<ext del cliente>: el original sin recodificar
    Storage::disk('public')->put('hp/uploads/c1/photoalbum/9/0_moto.jpg', '<html><body><script>alert(document.domain)</script></body></html>');

    $response = $this->get('/hp/uploads/c1/photoalbum/9/0_moto.jpg');

    // Hoy: 200 text/html sin Content-Security-Policy (el sandbox se decide por la extensión, el tipo por el contenido)
    $sandboxed = str_contains((string) $response->headers->get('Content-Security-Policy'), 'sandbox');
    $isHtml = str_starts_with((string) $response->headers->get('Content-Type'), 'text/html');
    expect($sandboxed || ! $isHtml)->toBeTrue();
})->skip(REVISION_CRUZADA_NUCLEO_PENDIENTE, 'Hallazgo #1 (S1): HpUploadsController decide el sandbox por la extensión');

it('#2 権限管理: ajax_group_authority_register.php no cambia permisos con un GET (sin token CSRF)', function () {
    seedNucleo();
    DB::table('tb_staff_group')->insert(['cd' => 900, 'name' => '一般', 'disp_flg' => '1']);
    DB::table('tb_kengen_contents')->insert(['cd' => 1001, 'name' => '会員登録', 'hyouji_flg' => '1']);
    DB::table('hatuban')->insert(['koumoku' => 'tb_kengen', 'kazu' => 1]);
    loginAs('master', 'secreto1');

    // Un enlace en otra web que el master abre con la sesión iniciada (SameSite=Lax deja pasar la navegación)
    $this->get('/system/category0/config/ajax_group_authority_register.php?act=update&staff_group=900&etsuran_flg_1001=1&shinki_flg_1001=1&shusei_flg_1001=1&sakujo_flg_1001=1');

    expect(DB::table('tb_kengen')->where('tb_staff_group_cd', 900)->exists())->toBeFalse();
})->skip(REVISION_CRUZADA_NUCLEO_PENDIENTE, 'Hallazgo #2 (S1): el registro de permisos acepta GET; el $.ajax del legacy no pone type: POST');

it('#3 権限: un staff de un grupo desactivado no recibe todos los permisos', function () {
    seedNucleo();
    DB::table('tb_staff_group')->insert(['cd' => 900, 'name' => '退職者', 'disp_flg' => '9']);
    DB::table('tb_kengen_contents')->insert(['cd' => 1001, 'name' => '会員登録', 'hyouji_flg' => '1']);
    DB::table('tb_kengen')->insert(['cd' => 1, 'tb_staff_group_cd' => 900, 'tb_kengen_contents_cd' => 1001,
        'etsuran_flg' => '', 'shinki_flg' => '', 'shusei_flg' => '', 'sakujo_flg' => '']);
    DB::table('tb_staff')->insert(['cd' => 2, 'office_cd' => 1, 'shop_cd' => 1, 'login_id' => 'ex', 'login_pass' => 'secreto2',
        'name' => '元店員', 'disp_flg' => '1', 'tb_staff_group_cd' => 900]);
    loginAs('ex', 'secreto2');

    // Hoy: el grupo desactivado no devuelve filas → matriz vacía → todos los permisos (como cKengen del legacy)
    expect(\Illuminate\Support\Facades\Gate::forUser(\App\Models\Staff::find(2))->allows('kengen.1001.4'))->toBeFalse();
})->skip(REVISION_CRUZADA_NUCLEO_PENDIENTE, 'Hallazgo #3 (S1, paridad: decide Japón): matriz vacía = todos los permisos');
