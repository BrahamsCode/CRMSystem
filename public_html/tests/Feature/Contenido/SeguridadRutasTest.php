<?php

use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

require_once __DIR__.'/../Nucleo/helpers.php';

/*
 * Endurecimiento S4 (Doc/qa/seguridad-contenido.md, Tarea A punto 1): ninguna ruta de S4 responde sin sesión
 * del personal, y アンケート管理 / 来店履歴管理 exigen su permiso (cKengen) en el servidor.
 */

/** Rutas de S4 en el panel: contenido, terminales, señalización, mypage y lo tomado de promoción (F6, F7, M5, M7, M8) */
function s4RutasPanel(): array
{
    $prefijos = [
        'admin.mypage.', 'admin.terminales.', 'admin.senalizacion.', 'legacy.mypage.', 'legacy.terminales.', 'legacy.senalizacion.',
        'admin.promocion.anketo', 'admin.promocion.visit.', 'admin.promocion.dm.', 'admin.promocion.push.', 'admin.promocion.base.',
        'legacy.promocion.push.', 'legacy.promocion.mail_mag.base',
    ];

    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RoutingRoute $r) => collect($prefijos)->contains(fn ($p) => str_starts_with((string) $r->getName(), $p)))
        ->values()->all();
}

/** URL con los parámetros rellenos con valores válidos para su `where` */
function s4UrlDe(RoutingRoute $route): string
{
    $valores = ['kind' => 'image', 'section' => 'cover', 'path' => 'x.jpg', 'file' => '1.xml'];
    $uri = preg_replace_callback('/\{(\w+)\??\}/', fn ($m) => $valores[$m[1]] ?? '1', $route->uri());

    return '/'.ltrim($uri, '/');
}

it('recorre más de 150 rutas de S4', function () {
    expect(count(s4RutasPanel()))->toBeGreaterThan(150);
});

it('sin sesión, ninguna ruta de S4 del panel responde: todas mandan al login', function () {
    $abiertas = [];
    foreach (s4RutasPanel() as $route) {
        $method = in_array('GET', $route->methods(), true) ? 'get' : 'post';
        $response = $this->{$method}(s4UrlDe($route));
        if (! $response->isRedirect() || ! str_contains((string) $response->headers->get('Location'), '/system/login.php')) {
            $abiertas[] = strtoupper($method).' '.s4UrlDe($route).' → '.$response->getStatusCode();
        }
    }

    expect($abiertas)->toBe([]);
});

it('アンケート管理 y 来店履歴管理: un staff sin el permiso recibe 403; con él entra', function () {
    seedNucleo();
    DB::table('tb_staff_group')->insert(['cd' => 900, 'name' => 'QA', 'disp_flg' => '1']);
    DB::table('tb_kengen_contents')->insert([['cd' => 1011, 'name' => 'アンケート', 'hyouji_flg' => '1'], ['cd' => 1012, 'name' => '来店履歴', 'hyouji_flg' => '1']]);
    DB::table('tb_staff')->insert([
        'cd' => 10, 'office_cd' => 1, 'shop_cd' => 1, 'login_id' => 'qa_sin', 'login_pass' => 'qa12345', 'name' => 'QA', 'disp_flg' => '1', 'tb_staff_group_cd' => 900,
    ]);
    // Sin ninguna fila en tb_kengen el legacy da todo: el grupo tiene otro permiso y ninguno de 1011/1012
    DB::table('tb_kengen_contents')->insert(['cd' => 1016, 'name' => 'オススメ', 'hyouji_flg' => '1']);
    DB::table('tb_kengen')->insert(['cd' => 3, 'tb_staff_group_cd' => 900, 'tb_kengen_contents_cd' => 1016, 'etsuran_flg' => '1', 'shinki_flg' => '0', 'shusei_flg' => '0', 'sakujo_flg' => '0']);
    loginAs('qa_sin', 'qa12345');

    $this->get(route('admin.promocion.anketo.index'))->assertForbidden();
    $this->get(route('admin.promocion.anketo.mail.select'))->assertForbidden();
    $this->get(route('admin.promocion.visit.stats'))->assertForbidden();
    $this->post(route('admin.promocion.visit.csv'))->assertForbidden();
    $this->get(route('admin.promocion.visit.touch-config'))->assertForbidden();

    DB::table('tb_kengen')->insert([
        ['cd' => 1, 'tb_staff_group_cd' => 900, 'tb_kengen_contents_cd' => 1011, 'etsuran_flg' => '1', 'shinki_flg' => '0', 'shusei_flg' => '0', 'sakujo_flg' => '0'],
        ['cd' => 2, 'tb_staff_group_cd' => 900, 'tb_kengen_contents_cd' => 1012, 'etsuran_flg' => '1', 'shinki_flg' => '0', 'shusei_flg' => '0', 'sakujo_flg' => '0'],
    ]);
    app()->forgetInstance(\App\Services\Nucleo\Kengen::class); // la matriz se guarda por proceso
    $this->get('/system/logout.php');
    loginAs('qa_sin', 'qa12345');

    $this->get(route('admin.promocion.anketo.index'))->assertOk();
    $this->get(route('admin.promocion.visit.stats'))->assertOk();
    $this->get(route('admin.promocion.visit.touch-config'))->assertForbidden();
});
