<?php

use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../../Operaciones/helpers.php';

/*
 * Revisión cruzada de seguridad de operaciones e integraciones (S4, 2026-11-30): Doc/qa/revision-cruzada-operaciones.md.
 * Cada prueba describe el comportamiento que se propone y hoy falla. Van saltadas: el dueño (S5) quita el skip al
 * arreglar su fila. Para ver que fallan: poner REVISION_CRUZADA_OPERACIONES_PENDIENTE a false.
 */
const REVISION_CRUZADA_OPERACIONES_PENDIENTE = true;
const RCO_FIXTURES = __DIR__.'/../../../Fixtures/integraciones';

it('#1 スタッフ検索: un empleado sin permisos no puede usar login_pass como condición (oráculo de la clave del master)', function () {
    seedOperaciones();
    staffUser(2);
    // Víctima: otro empleado (la lista de スタッフ no incluye al master; con él vale el mismo método por cd)
    staffUser(3, ['login_id' => 'tencho', 'login_pass' => 'secreto9', 'name' => '店長']);
    DB::table('tb_kengen_contents')->insert(['cd' => 1016, 'hyouji_flg' => '1']);
    DB::table('tb_staff_group')->insert(['cd' => 900, 'name' => 'QA', 'disp_flg' => '1']);
    DB::table('tb_staff')->where('cd', 2)->update(['tb_staff_group_cd' => 900]);
    DB::table('tb_kengen')->insert(['cd' => 1, 'tb_staff_group_cd' => 900, 'tb_kengen_contents_cd' => 1016,
        'etsuran_flg' => '1', 'shinki_flg' => '', 'shusei_flg' => '', 'sakujo_flg' => '']);
    loginAs('u2', 'p');

    $count = function (string $fragment) {
        $this->post('/admin/operaciones/staff/search', ['search_staff' => '1', 'login_id' => 'tencho', 'login_id_type' => 'xxx',
            'login_pass' => $fragment, 'login_pass_type' => 'xxx']);
        preg_match('/(\d+)<\/span>件見つかりました/u', $this->get('/admin/operaciones/staff?act=up')->getContent(), $m);

        return $m[1] ?? '0';
    };

    // Hoy: «secreto» encuentra al empleado (1) y «zzz» no (0): la clave se reconstruye carácter a carácter
    $a = $count('secreto');
    $b = $count('zzz');
    expect($a)->toBe($b);
})->skip(REVISION_CRUZADA_OPERACIONES_PENDIENTE, 'Hallazgo #1 (S5): StaffSearch::isColumn acepta login_pass/rank_pass');

it('#3 API de la tienda móvil: /api/auth no da un JWT con user_id y password booleanos', function () {
    $keys = realpath(RCO_FIXTURES.'/keys');
    config([
        'services.mobileshop.private_key_path' => $keys.'/test-only-private.pem',
        'services.mobileshop.public_key_path' => $keys.'/test-only-public.pem',
        'services.mobileshop.api_user' => 'fixture-user',
        'services.mobileshop.api_pass' => 'fixture-pass',
    ]);

    $response = $this->call('POST', '/api/auth', [], [], [], ['CONTENT_TYPE' => 'application/json'],
        json_encode(['user_id' => true, 'password' => true]));

    // Hoy: true == 'fixture-user' en PHP 8 → «Success.» con un JWT de 30 días
    expect(json_decode($response->getContent())->jwt ?? null)->toBeNull();
})->skip(REVISION_CRUZADA_OPERACIONES_PENDIENTE, 'Hallazgo #3 (S5): MobileShopJwt::validCredentials compara con ==');

it('#6 CTI: la ficha del socio no ejecuta HTML guardado en su nombre (alta pública de appview)', function () {
    DB::table('tb_customer')->insert(['cd' => 1, 'id' => 'K1', 'name' => '<img src=x onerror=alert(1)>', 'disp_flg' => '1',
        'touroku_kubun' => '2', 'update_date' => '1']);

    $this->get('/system/desktop_request/customerDetailHtml.php?cd=1')
        ->assertDontSee('<img src=x onerror=alert(1)>', false);
})->skip(REVISION_CRUZADA_OPERACIONES_PENDIENTE, 'Hallazgo #6 (S5): cti/customer-detail.php pinta tb_customer sin escapar');

it('#7 appview/coupon_control.php: no usa un cupón de otro socio', function () {
    foreach (['legacy-base.sql', 'legacy-seed.sql', 'appview-seed.sql'] as $file) {
        DB::unprepared(file_get_contents(RCO_FIXTURES.'/'.$file));
    }

    // El cupón 100 es del socio 1609897927001809158; la petición dice ser otro socio
    $this->post('/appview/coupon_control.php', ['act' => 'use', 'my_coupon_cd' => '100', 'customer_cd' => '1', 'tb_shop_cd' => '1']);

    expect(DB::table('tb_mycoupon')->where('cd', 100)->exists())->toBeTrue();
})->skip(REVISION_CRUZADA_OPERACIONES_PENDIENTE, 'Hallazgo #7 (S5): Mycoupon::find sin tb_customer_cd');
