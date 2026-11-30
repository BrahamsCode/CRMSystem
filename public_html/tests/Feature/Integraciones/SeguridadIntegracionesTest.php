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
