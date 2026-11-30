<?php

/**
 * Medición de rendimiento de S5 (fase de endurecimiento, tarea B). Uso:
 *   bash scripts/en-docker.sh php -d memory_limit=1G tests/Rendimiento/medir-operaciones.php [filtro]
 * Antes: VolumenSeeder (S2) y OperacionesVolumenSeeder (S5) en la BD de desarrollo del worktree.
 * Las claves de la API JWT y de tool/api se fijan en memoria (las de prueba de tests/Fixtures).
 * Lanza las peticiones por el kernel HTTP (sin servidor) contra la BD de desarrollo del worktree y
 * mide tiempo, consultas, la consulta más lenta y la memoria pico de cada una.
 */

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$filtro = $argv[1] ?? '';
$keys = realpath(__DIR__.'/../Fixtures/integraciones/keys');
config([
    'services.crm.api_key' => 'medir',
    'services.mobileshop.private_key_path' => $keys.'/test-only-private.pem',
    'services.mobileshop.public_key_path' => $keys.'/test-only-public.pem',
    'services.mobileshop.api_user' => 'medir', 'services.mobileshop.api_pass' => 'medir',
    'services.mobileshop.domain_list' => 'test', 'services.mobileshop.extlink_enabled' => false,
    'app.debug' => false,
]);

$cookies = [];
function pedir(string $method, string $uri, array $params = [], ?string $body = null, array $server = []): array
{
    global $kernel, $cookies, $app;
    array_walk_recursive($params, function (&$v) { $v = (string) $v; }); // como en HTTP: todo texto
    $request = Request::create($uri, $method, $params, $cookies, [], $server + ['HTTP_HOST' => 'localhost'], $body);
    DB::flushQueryLog();
    DB::enableQueryLog();
    gc_collect_cycles();
    memory_reset_peak_usage();
    $base = memory_get_usage();
    $t = hrtime(true);
    $response = $kernel->handle($request);
    if ($response instanceof StreamedResponse) {
        ob_start();
        $response->sendContent();
        $content = (string) ob_get_clean();
    } else {
        $content = (string) $response->getContent();
    }
    $ms = (hrtime(true) - $t) / 1e6;
    $peak = memory_get_peak_usage() - $base;
    $queries = DB::getQueryLog();
    DB::disableQueryLog();
    $kernel->terminate($request, $response);
    foreach ($response->headers->getCookies() as $cookie) {
        $cookies[$cookie->getName()] = $cookie->getValue();
    }
    usort($queries, fn ($a, $b) => $b['time'] <=> $a['time']);

    return ['status' => $response->getStatusCode(), 'ms' => $ms, 'q' => count($queries), 'slow' => $queries[0] ?? null,
        'mem' => $peak, 'len' => strlen($content), 'content' => $content, 'location' => $response->headers->get('Location')];
}

function medir(string $label, string $method, string $uri, array $params = [], ?string $body = null, array $server = []): void
{
    global $filtro;
    if ($filtro !== '' && ! str_contains($label, $filtro)) {
        return;
    }
    pedir($method, $uri, $params, $body, $server); // calentamiento (caché de esquema, vistas compiladas)
    $r = pedir($method, $uri, $params, $body, $server);
    printf("%-46s %3d %8.1f ms %4d q %7.1f MB %9d B | lenta %6.1f ms: %s\n", $label, $r['status'], $r['ms'], $r['q'],
        $r['mem'] / 1048576, $r['len'], $r['slow']['time'] ?? 0, mb_strimwidth(preg_replace('/\s+/', ' ', $r['slow']['query'] ?? ''), 0, 110, '…'));
}

// Socio con más visitas, su móvil y su id
$top = DB::selectOne('SELECT user_cd, count(*) AS n FROM tb_raiten_rireki GROUP BY user_cd ORDER BY n DESC LIMIT 1');
$cust = DB::table('tb_customer')->where('cd', $top->user_cd)->first(['cd', 'id', 'login_id', 'kojin_mobile', 'name']);
$visit = DB::table('tb_raiten_rireki')->where('user_cd', $cust->cd)->orderByDesc('raiten_time')->value('cd');
$tel = (string) $cust->kojin_mobile; // tal cual está guardado (CTI busca igualdad)
$telDigits = preg_replace('/\D/', '', $tel);
printf("socio cd=%d visitas=%d tel=%s\n\n", $cust->cd, $top->n, $tel);

// ── tool/api ──
$k = ['key' => 'medir'];
medir('tool searchCustomerList sin filtro', 'GET', '/system/tool/api/category1/searchCustomerList.php', $k);
medir('tool searchCustomerList keyword=vol', 'GET', '/system/tool/api/category1/searchCustomerList.php', $k + ['keyword' => 'vol']);
medir('tool searchCustomerList keyword=nombre', 'GET', '/system/tool/api/category1/searchCustomerList.php', $k + ['keyword' => mb_substr((string) $cust->name, 0, 2)]);
medir('tool searchCustomerList offset=40000', 'GET', '/system/tool/api/category1/searchCustomerList.php', $k + ['offset' => '40000']);
medir('tool getCustomerDetail', 'GET', '/system/tool/api/category1/getCustomerDetail.php', $k + ['cd' => $cust->cd]);
medir('tool getRaitenList del socio', 'GET', '/system/tool/api/category1/getRaitenList.php', $k + ['cd' => $cust->cd]);
medir('tool getRaitenList todas', 'GET', '/system/tool/api/category1/getRaitenList.php', $k);
medir('tool getRaitenList rango 1 mes', 'GET', '/system/tool/api/category1/getRaitenList.php', $k + ['s_date' => date('Y/m/d', strtotime('-1 month')), 'e_date' => date('Y/m/d')]);
medir('tool getRaitenDetail', 'GET', '/system/tool/api/category1/getRaitenDetail.php', $k + ['cd' => $visit]);
medir('tool getStaffList', 'GET', '/system/tool/api/category5/getStaffList.php', $k);

// ── CTI ──
medir('cti ctiWindow tel', 'GET', '/system/desktop_request/ctiWindow.php', ['tel' => $telDigits]);
medir('cti jGetCustomerData tel', 'GET', '/system/desktop_request/jGetCustomerData.php', ['tel' => $tel]);
medir('cti customerDetailHtml cd', 'GET', '/system/desktop_request/customerDetailHtml.php', ['cd' => $cust->cd]);

// ── API JWT ──
$auth = pedir('POST', '/api/auth', [], json_encode(['user_id' => 'medir', 'password' => 'medir']), ['CONTENT_TYPE' => 'application/json']);
$jwt = json_decode($auth['content'])->jwt ?? '';
$h = ['HTTP_AUTHORIZATION' => 'Bearer '.$jwt, 'CONTENT_TYPE' => 'application/json'];
medir('api customer name LIKE', 'GET', '/api/customer', [], json_encode(['name' => mb_substr((string) $cust->name, 0, 1)]), $h);
medir('api customer kojin_mobile', 'GET', '/api/customer', [], json_encode(['kojin_mobile' => $cust->kojin_mobile]), $h);
medir('api point (historial)', 'GET', '/api/point', [], json_encode(['user_id' => $cust->id]), $h);
medir('api mobile_shop/customer lista', 'GET', '/api/mobile_shop/customer', [], json_encode(['disp_flg' => 1, 'page' => 1]), $h);
medir('api mobile_shop/customer lista p.400', 'GET', '/api/mobile_shop/customer', [], json_encode(['disp_flg' => 1, 'page' => 400]), $h);
medir('api mobile_shop/customer/<id>', 'GET', '/api/mobile_shop/customer/'.$cust->id, [], '{}', $h);
medir('api mobile_shop/point', 'GET', '/api/mobile_shop/point', [], json_encode(['customer_id' => $cust->id]), $h);

// ── appview / mpa ──
medir('appview memberId', 'GET', '/appview/memberId.php', ['customer_cd' => $cust->cd]);
medir('appview coupon', 'GET', '/appview/coupon.php', ['customer_cd' => $cust->cd]);
medir('appview stamp', 'GET', '/appview/stamp.php', ['customer_cd' => $cust->cd]);
medir('mpa corresponding', 'GET', '/api/mpa_corresponding.php', ['login_id' => $cust->login_id]);
medir('mpa getTopBanner', 'GET', '/api/mpa_getTopBanner.php', ['login_id' => $cust->login_id]);

// ── Panel (sesión del master) ──
$login = pedir('GET', '/system/login.php');
preg_match('/name="_token" value="([^"]+)"/', $login['content'], $m);
$master = DB::table('tb_staff')->where('login_id', 'master')->first(['login_pass']);
$r = pedir('POST', '/system/login.php', ['_token' => $m[1] ?? '', 'admin_id' => 'master', 'admin_pass' => $master->login_pass, 'act' => 'login']);
printf("\nlogin master: %d → %s\n", $r['status'], $r['location']);
$token = fn () => preg_match('/name="_token" value="([^"]+)"/', pedir('GET', '/admin/operaciones/staff')['content'], $mm) ? $mm[1] : '';
$hoy = now('Asia/Tokyo')->subDay(); // ayer: jornada completa
$staffCd = (int) DB::table('kintai_tb_hiduke')->orderByDesc('hiduke')->value('tb_staff_cd');
$shop = (int) DB::table('tb_staff')->where('cd', $staffCd)->value('shop_cd');
medir('panel スタッフ一覧', 'GET', '/admin/operaciones/staff');
medir('panel スタッフ CSV', 'POST', '/admin/operaciones/staff/csv', ['_token' => $token()]);
medir('panel 勤怠 lista del día', 'GET', '/admin/operaciones/kintai', ['shop' => $shop]);
medir('panel 勤怠 CSV diario', 'GET', '/admin/operaciones/kintai/csv', ['shop' => $shop, 'yy' => $hoy->year, 'mm' => $hoy->month, 'dd' => $hoy->day]);
medir('panel 勤怠 CSV mensual', 'GET', '/admin/operaciones/kintai/csv/monthly', ['staff' => $staffCd, 'yy' => $hoy->year, 'mm' => $hoy->format('m')]);
medir('panel 日別シフト', 'GET', '/admin/operaciones/shifts/day', ['shop_cd' => $shop]);
medir('panel 月別シフト', 'GET', '/admin/operaciones/shifts/month', ['shop_cd' => $shop, 'staff_cd' => $staffCd]);
medir('panel インフォメーション', 'GET', '/admin/operaciones/information');
medir('panel 営業日設定', 'GET', '/admin/operaciones/shop-work');

