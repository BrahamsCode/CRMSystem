<?php

use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../Nucleo/helpers.php';

/*
 * Revisión cruzada de S4 sobre las integraciones de S5 (Doc/qa/revision-cruzada-operaciones.md), arreglos sin
 * cambiar el contrato: mismas URL, parámetros y respuestas para un cliente legítimo.
 */
const SEG_INT_FIXTURES = __DIR__.'/../../Fixtures/integraciones';

function segIntMobileShopConfig(): void
{
    $keys = realpath(SEG_INT_FIXTURES.'/keys');
    config([
        'services.mobileshop.private_key_path' => $keys.'/test-only-private.pem',
        'services.mobileshop.public_key_path' => $keys.'/test-only-public.pem',
        'services.mobileshop.api_user' => 'fixture-user',
        'services.mobileshop.api_pass' => 'fixture-pass',
    ]);
}

function segIntAuth($test, mixed $user, mixed $pass): ?string
{
    $response = $test->call('POST', '/api/auth', [], [], [], ['CONTENT_TYPE' => 'application/json'],
        json_encode(['user_id' => $user, 'password' => $pass]));

    return json_decode($response->getContent())->jwt ?? null;
}

it('/api/auth: booleanos, null o arrays en el JSON no dan un JWT; las credenciales buenas sí (#3)', function () {
    segIntMobileShopConfig();

    foreach ([[true, true], ['fixture-user', true], [true, 'fixture-pass'], [null, null], [['x'], ['y']], [0, 0], ['fixture-user', 'otra']] as [$user, $pass]) {
        expect(segIntAuth($this, $user, $pass))->toBeNull(json_encode([$user, $pass]));
    }
    expect(segIntAuth($this, 'fixture-user', 'fixture-pass'))->toBeString();

    // Un cliente que mande la clave numérica como número sigue entrando
    config(['services.mobileshop.api_user' => '12345', 'services.mobileshop.api_pass' => '6789']);
    expect(segIntAuth($this, 12345, 6789))->toBeString();
});

function segIntFixtures(): void
{
    foreach (['legacy-base.sql', 'legacy-seed.sql', 'appview-seed.sql'] as $file) {
        DB::unprepared(file_get_contents(SEG_INT_FIXTURES.'/'.$file));
    }
}

it('mobile_shop/passcode: un booleano no vale; los ceros a la izquierda siguen valiendo (#5)', function () {
    DB::table('contents_master')->insert(['cd' => 1, 'category' => 'mobileshop', 'field' => 'mobileshop_auth_passcode',
        'int_data' => 1, 'text_data' => '4321', 'update_date' => '1', 'disp_flg' => '1']);
    $api = app(\App\Services\Integraciones\MobileShop\MobileShopApi::class);

    expect($api->passcodeMatches(1, true))->toBeFalse()
        ->and($api->passcodeMatches(1, ['4321']))->toBeFalse()
        ->and($api->passcodeMatches(1, '0000'))->toBeFalse()
        ->and($api->passcodeMatches(1, '4321x'))->toBeFalse()
        ->and($api->passcodeMatches(1, '4321'))->toBeTrue()
        ->and($api->passcodeMatches(1, '04321'))->toBeTrue() // contrato: ms_passcode_leading_zero
        ->and($api->passcodeMatches(1, 4321))->toBeTrue();
});

it('/api/customer: login_pass no es un filtro (oráculo de la clave del socio) (#16)', function () {
    $api = app(\App\Services\Integraciones\MobileShop\MobileShopApi::class);

    expect(fn () => $api->searchCustomers(['login_pass' => '12']))->toThrow(\App\Services\Integraciones\MobileShop\InvalidFilterException::class)
        ->and(fn () => $api->searchCustomers(['registration_id' => 'x']))->toThrow(\App\Services\Integraciones\MobileShop\InvalidFilterException::class);
});

it('CTI: la ficha del socio no ejecuta HTML guardado en su nombre (alta pública de appview) (#6)', function () {
    DB::table('tb_customer')->insert(['cd' => 1, 'id' => 'K1', 'name' => '<img src=x onerror=alert(1)>', 'name_kana' => 'ヤマダ & サン',
        'disp_flg' => '1', 'touroku_kubun' => '2', 'update_date' => '1']);

    $this->get('/system/desktop_request/customerDetailHtml.php?cd=1')
        ->assertDontSee('<img src=x onerror=alert(1)>', false)
        ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)
        ->assertSee('ヤマダ &amp; サン', false);
});

it('appview/coupon_control.php: no usa un cupón de otro socio; el suyo sí (#7)', function () {
    segIntFixtures();

    // El cupón 100 es del socio 1609897927001809158; la petición dice ser otro socio
    $this->post('/appview/coupon_control.php', ['act' => 'use', 'my_coupon_cd' => '100', 'customer_cd' => '1', 'tb_shop_cd' => '1'])
        ->assertStatus(302)->assertHeader('Location', './coupon.php?customer_cd=1');
    expect(DB::table('tb_mycoupon')->where('cd', 100)->exists())->toBeTrue();

    $this->post('/appview/coupon_control.php', ['act' => 'use', 'my_coupon_cd' => '100', 'customer_cd' => '1609897927001809158', 'tb_shop_cd' => '1']);
    expect(DB::table('tb_mycoupon')->where('cd', 100)->exists())->toBeFalse();
});

it('appview/customerUpdate.php: el customer_cd que no es de nadie no se pinta sin escapar (#8)', function () {
    segIntFixtures();

    $this->get('/appview/customerUpdate.php?domain=test.crm-s.net&customer_cd='.rawurlencode('"><script>alert(1)</script>'))
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('value="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;"', false);
});

it('member_login, ptag: límite de peticiones por socio / IP (#9, #14)', function () {
    foreach (range(1, 10) as $i) {
        expect($this->post('/appview/member_login.php', ['login_id' => 'K1', 'login_pass' => sprintf('%04d', $i)])->getStatusCode())->not->toBe(429);
    }
    $this->post('/appview/member_login.php', ['login_id' => 'K1', 'login_pass' => '0011'])->assertStatus(429);
    // Otro socio desde la misma IP no se ve afectado (CGNAT de los móviles)
    expect($this->post('/appview/member_login.php', ['login_id' => 'K2', 'login_pass' => '0000'])->getStatusCode())->not->toBe(429);

    foreach (range(1, 60) as $i) {
        $this->get('/ptag/abc');
    }
    $this->get('/ptag/abc')->assertStatus(429);
});
