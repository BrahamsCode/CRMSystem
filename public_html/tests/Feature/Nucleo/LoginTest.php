<?php

use App\Models\Staff;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

require_once __DIR__ . '/helpers.php';

// Login del personal contra tb_staff, como system/login.php / logout.php / session.php

it('UI clásica: muestra la pantalla de login del legacy', function () {
    config(['crm.ui' => 'legacy']);
    seedNucleo();

    $this->get('/system/login.php')
        ->assertOk()
        ->assertSee('<title>ログイン shop</title>', false)
        ->assertSee('/system/css/mainStyle.css', false)
        ->assertSee('CRM System 管理画面へようこそ')
        ->assertSee('id="admin_id"', false)
        ->assertSee('id="admin_pass"', false)
        ->assertSee('id="logincheck"', false)
        ->assertSee('img_login_exlink_crm.png', false);
});

it('UI moderna: el login conserva el formulario del legacy (campos, textos y destino) sin CSS del legacy', function () {
    seedNucleo();

    $html = $this->get('/system/login.php')
        ->assertOk()
        ->assertSee('<title>ログイン shop</title>', false)
        ->assertSee('data-ui="moderna"', false)
        ->assertSee('CRM System 管理画面へようこそ')
        ->assertSee('総合業務管理システム')
        ->assertSee('ユーザーID、パスワードをご入力ください。')
        ->assertSee('<form method="post" name="form1" id="form1" action="/system/login.php"', false)
        ->assertSee('name="admin_id"', false)
        ->assertSee('id="admin_pass"', false)
        ->assertSee('name="logincheck"', false)
        ->assertSee('<input type="hidden" name="act" id="act" value="login" />', false)
        ->assertSee('name="login" id="login" value="ログインする"', false)
        ->assertSee('img_login_exlink_crm.png', false)
        ->assertDontSee('/system/css/', false)
        ->getContent();

    // Etiquetas de verdad para cada campo (accesibilidad)
    expect($html)->toContain('<label class="ui-field__label" for="admin_id">USER ID')
        ->and($html)->toContain('<label class="ui-field__label" for="admin_pass">PASSWORD');

    // Los errores se ven en el aviso y marcan los campos
    $this->post('/system/login.php', ['admin_id' => 'master', 'admin_pass' => 'mal', 'act' => 'login']);
    $this->get('/system/login.php')->assertSee('id="errorMsg"', false)->assertSee('aria-invalid="true"', false);
});

it('entra con login_id y login_pass, registra el historial y va a システム選択', function () {
    seedNucleo();

    loginAs('master', 'secreto1')->assertRedirect('/system/select.php');

    $this->assertAuthenticatedAs(Staff::find(1), 'admin');
    $fila = DB::table('tb_login_rireki')->first();
    expect($fila->cd)->toBe(1)
        ->and($fila->staff_cd)->toBe(1)
        ->and($fila->staff_name)->toBe('管理者')
        ->and($fila->komento)->toBe('ログイン')
        ->and((int) $fila->update)->toBeGreaterThan(0)
        ->and(DB::table('hatuban')->where('koumoku', 'tb_login_rireki')->value('kazu'))->toBe(2);
});

it('muestra los mensajes de error del legacy', function (string $id, string $pass, string $mensaje) {
    seedNucleo();
    DB::table('tb_staff')->insert(['cd' => 2, 'shop_cd' => 1, 'login_id' => 'baja', 'login_pass' => 'x', 'disp_flg' => '9']);

    loginAs($id, $pass)->assertRedirect('/system/login.php');
    $this->get('/system/login.php')->assertSee($mensaje);
    $this->assertGuest('admin');
})->with([
    'clave incorrecta' => ['master', 'mala', '※パスワードが正しくありません。'],
    'usuario desconocido' => ['nadie', 'x', '※ご入力のユーザーIDは無効です。'],
    'usuario dado de baja' => ['baja', 'x', '※ご入力のユーザーIDは無効です。'],
    'sin usuario' => ['', '', '※ユーザーIDを入力してください。'],
    'sin clave' => ['master', '', '※パスワードを入力してください。'],
]);

it('no acepta las claves internas de soporte escritas en el formulario', function () {
    config(['crm.support.support_master_pass' => 'clave-soporte']);
    seedNucleo();

    loginAs('master', 'clave-soporte')->assertRedirect('/system/login.php');
    $this->get('/system/login.php')->assertSee('※ご入力の情報は無効です。');
});

it('entra como master con extsupport si el servidor de soporte valida la clave', function () {
    config(['crm.support.support_master_pass' => 'clave-soporte', 'crm.support.api_host' => 'soporte.test', 'crm.gapi.enabled' => true]);
    Http::fake(['soporte.test/*' => Http::response(['status' => 'ok', 'data' => ['access_level' => 'master']])]);
    seedNucleo();

    loginAs('extsupport', '123456')->assertRedirect('/system/select.php');

    $this->assertAuthenticatedAs(Staff::find(1), 'admin');
    expect(session('nucleo.support_login'))->toBeTrue()
        ->and(session('nucleo.support_master'))->toBeTrue()
        ->and(DB::table('tb_login_rireki')->value('komento'))->toBe('ログイン ワンタイムパスワード: 123456');
});

it('con g-api apagado (fuera de producción) no consulta al soporte y extsupport no entra', function () {
    config(['crm.support.support_master_pass' => 'clave-soporte', 'crm.support.api_host' => 'soporte.test', 'crm.gapi.enabled' => false]);
    Http::fake();
    seedNucleo();

    loginAs('extsupport', '123456')->assertRedirect('/system/login.php');

    $this->assertGuest('admin');
    Http::assertNothingSent();
});

it('recuerda solo el usuario si se marca la casilla', function () {
    seedNucleo();

    $this->post('/system/login.php', ['admin_id' => 'master', 'admin_pass' => 'secreto1', 'logincheck' => 'check'])
        ->assertCookie('admin_login_id', 'master');
});

it('manda al login sin sesión y a システム選択 con sesión', function () {
    seedNucleo();

    $this->get('/system/select.php')->assertRedirect('/system/login.php');

    loginAs('master', 'secreto1');
    $this->get('/system/login.php')->assertRedirect('/system/select.php');
});

it('cierra la sesión, registra ログアウト y vuelve al login', function () {
    seedNucleo();
    loginAs('master', 'secreto1');

    $this->get('/system/logout.php')->assertRedirect('/system/login.php');

    $this->assertGuest('admin');
    expect(DB::table('tb_login_rireki')->orderBy('cd')->pluck('komento')->all())->toBe(['ログイン', 'ログアウト']);
});

it('expulsa la sesión si cambia la clave del staff, como session.php', function () {
    seedNucleo();
    loginAs('master', 'secreto1');
    $this->get('/system/select.php')->assertOk();

    DB::table('tb_staff')->where('cd', 1)->update(['login_pass' => 'nueva']);
    app('auth')->forgetGuards(); // cada petición real relee el staff; en la prueba el guard lo guarda en memoria

    $this->get('/system/select.php')->assertRedirect('/system/login.php');
    $this->assertGuest('admin');
});

it('deja shop_cd y master_cd en la sesión, como session.php', function () {
    seedNucleo();

    loginAs('master', 'secreto1');

    expect(session('shop_cd'))->toBe(1)->and(session('master_cd'))->toBe(1);
});

it('comparte $siteName con todas las vistas (tb_office cd=1)', function () {
    seedNucleo();

    expect(Illuminate\Support\Facades\Blade::render('{{ $siteName }}'))->toBe('shop');
});

it('el login de soporte valida con el dominio de APP_URL, no con la cabecera Host (revisión cruzada de S4, #4)', function () {
    config(['app.url' => 'https://cliente-a.crm-s.net', 'crm.support.support_master_pass' => 'clave-soporte',
        'crm.support.api_host' => 'soporte.test', 'crm.gapi.enabled' => true]);
    Http::fake(['soporte.test/*' => Http::response(['status' => 'ng'])]);
    seedNucleo();

    // una clave de soporte de otro cliente, con su Host en la petición
    $this->withServerVariables(['HTTP_HOST' => 'cliente-b.crm-s.net'])
        ->post('/system/login.php', ['admin_id' => 'extsupport', 'admin_pass' => '123456', 'act' => 'login']);

    Http::assertSent(fn ($request) => str_contains($request->url(), 'domain=cliente-a.crm-s.net'));
    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'cliente-b'));
});

it('además del límite por usuario e IP, limita los intentos por usuario aunque cambie la IP (revisión cruzada de S4, #6)', function () {
    seedNucleo();

    for ($i = 0; $i < 100; $i++) {
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.' . intdiv($i, 250) . '.' . ($i % 250 + 1)])
            ->post('/system/login.php', ['admin_id' => 'master', 'admin_pass' => 'mala', 'act' => 'login'])
            ->assertRedirect('/system/login.php');
    }

    // intento 101 desde otra IP: bloqueado, aunque la clave sea la buena
    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.50'])
        ->post('/system/login.php', ['admin_id' => 'master', 'admin_pass' => 'secreto1', 'act' => 'login'])
        ->assertStatus(429);
    $this->assertGuest('admin');

    // otro usuario sigue entrando
    DB::table('tb_staff')->insert(['cd' => 2, 'office_cd' => 1, 'shop_cd' => 1, 'login_id' => 'otro', 'login_pass' => 'clave2', 'name' => '他', 'disp_flg' => '1']);
    loginAs('otro', 'clave2')->assertRedirect('/system/select.php');
});
