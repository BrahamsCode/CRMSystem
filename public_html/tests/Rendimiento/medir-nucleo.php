<?php

/**
 * Medición de rendimiento del núcleo (S1, fase de endurecimiento, tarea B). Uso:
 *   bash scripts/en-docker.sh php -d memory_limit=1G tests/Rendimiento/medir-nucleo.php [filtro]
 * Antes: VolumenSeeder (S2) en la BD de desarrollo del worktree.
 * Lanza las peticiones por el kernel HTTP (sin servidor), con una de calentamiento y la segunda medida:
 * tiempo, consultas, la consulta más lenta, memoria pico y tamaño. Mismo esquema que medir-operaciones.php (S5).
 */

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['app.debug' => false, 'crm.gapi_enabled' => false]);

$filtro = $argv[1] ?? '';
$cookies = [];

function pedir(string $method, string $uri, array $params = []): array
{
    global $kernel, $cookies;
    $request = Request::create($uri, $method, $params, $cookies, [], ['HTTP_HOST' => 'localhost']);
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
        'mem' => $peak, 'len' => strlen($content), 'content' => $content, 'location' => $response->headers->get('Location'),
        'queries' => $queries];
}

function medir(string $label, string $method, string $uri, array $params = []): void
{
    global $filtro;
    if ($filtro !== '' && ! str_contains($label, $filtro)) {
        return;
    }
    pedir($method, $uri, $params); // calentamiento
    $r = pedir($method, $uri, $params);
    printf("%-40s %3d %8.1f ms %4d q %6.1f MB %8d B | lenta %6.1f ms: %s\n", $label, $r['status'], $r['ms'], $r['q'],
        $r['mem'] / 1048576, $r['len'], $r['slow']['time'] ?? 0, mb_strimwidth(preg_replace('/\s+/', ' ', $r['slow']['query'] ?? ''), 0, 100, '…'));
    if (getenv('MEDIR_SQL')) { // MEDIR_SQL=1: todas las consultas de la petición medida
        foreach ($r['queries'] as $q) {
            printf("    %6.1f ms  %s
", $q['time'], mb_strimwidth(preg_replace('/\s+/', ' ', $q['query']), 0, 150, '…'));
        }
    }
}

/** Entra con el formulario del legacy (token de la página de login) */
function entrar(string $loginId): void
{
    global $cookies;
    $cookies = [];
    Auth::guard('admin')->logout();
    $login = pedir('GET', '/system/login.php');
    preg_match('/name="_token" value="([^"]+)"/', $login['content'], $m);
    $pass = (string) DB::table('tb_staff')->where('login_id', $loginId)->where('disp_flg', '1')->value('login_pass');
    $r = pedir('POST', '/system/login.php', ['_token' => $m[1] ?? '', 'admin_id' => $loginId, 'admin_pass' => $pass, 'act' => 'login']);
    printf("\nlogin %s: %d → %s\n", $loginId, $r['status'], $r['location']);
}

$socios = DB::table('tb_customer')->count();
$shop = DB::selectOne("SELECT tb_shop_cd, count(*) AS n FROM tb_customer WHERE touroku_kubun = '2' GROUP BY tb_shop_cd ORDER BY n DESC LIMIT 1");
$staffTienda = (string) DB::table('tb_staff')->where('shop_cd', $shop->tb_shop_cd)->where('disp_flg', '1')
    ->where('login_id', '<>', 'master')->whereNotNull('login_pass')->where('login_pass', '<>', '')->orderBy('cd')->value('login_id');
printf("socios=%d; tienda con más socios cd=%d (%d); staff de esa tienda: %s\n", $socios, $shop->tb_shop_cd, $shop->n, $staffTienda);

// ── Login ──
medir('login GET', 'GET', '/system/login.php');

// ── master ──
entrar('master');
medir('master システム選択', 'GET', '/system/select.php');
medir('master category1 (contador de socios)', 'GET', '/system/category1/index.php');
medir('master category3 (contador de socios)', 'GET', '/system/category3/index.php');
medir('master category5', 'GET', '/system/category5/index.php');
medir('master category6', 'GET', '/system/category6/index.php');
medir('master category7', 'GET', '/system/category7/index.php');
medir('master category0', 'GET', '/system/category0/index.php');
medir('master 店舗情報管理 lista', 'GET', '/system/category0/shop/shop_list.php');
medir('master 店舗情報 detalle', 'GET', '/system/category0/shop/shop_detail.php', ['shop_cd' => $shop->tb_shop_cd]);
medir('master 店舗情報 formulario', 'GET', '/system/category0/shop/shop_new.php', ['shop_cd' => $shop->tb_shop_cd]);
medir('master 店舗グループ', 'GET', '/system/category0/shop/shop_category.php');
medir('master エリア管理', 'GET', '/system/category0/config/area.php');
medir('master 権限管理', 'GET', '/system/category0/config/authority.php');
medir('master ショートカット管理', 'GET', '/system/category0/config/bookmark.php');
medir('master 機能設定', 'GET', '/system/category0/config/features_config.php');
medir('master 基本情報確認・変更', 'GET', '/system/category0/config/config.php');
medir('master zip.php', 'GET', '/system/inc/zip.php', ['zip' => '5300001']);
medir('master graph_pie', 'GET', '/system/inc/graph_pie.php', ['v' => 'a,1|b,2|c,3']);
medir('master お問い合わせ', 'GET', '/system/contact/index.php');
// pantallas de módulos con el menú largo de 販売促進管理 (para ver las consultas del layout; las midió S3)
medir('master 予定配信 (promoción)', 'GET', '/admin/promocion/mail_mag/mail_future_list');
medir('master 過去配信 (promoción)', 'GET', '/admin/promocion/mail_mag/mail_past');
medir('master ポイントルール (promoción)', 'GET', '/admin/promocion/point/point_rules_list');

// ── staff de tienda (contador limitado a su tienda) ──
if ($staffTienda !== '') {
    entrar($staffTienda);
    medir('tienda システム選択', 'GET', '/system/select.php');
    medir('tienda category1 (contador de socios)', 'GET', '/system/category1/index.php');
    medir('tienda category3 (contador de socios)', 'GET', '/system/category3/index.php');
}
