<?php

/**
 * Recorrido del núcleo sobre una BD con datos (fase de pruebas aleatorias, Tarea B; S1). Uso:
 *   bash scripts/en-docker.sh php -d memory_limit=1G tests/Rendimiento/recorrer-nucleo.php
 * Antes: DemoSeeder y AleatorioSeeder (una o varias semillas) en la BD de desarrollo del worktree.
 *
 * Solo hace GET (no guarda nada). Lanza las peticiones por el kernel HTTP (sin servidor), como medir-nucleo.php. Con
 * master, 店長, QA部分権限, un staff de 閲覧のみ y uno de un grupo desactivado (los dos de NucleoAleatorioSeeder):
 * - システム選択, cada pestaña de módulo y cada enlace de su cabecera, menú lateral y ショートカット (siguiendo
 *   redirecciones): ninguno puede dar 403, 404 ni 500;
 * - las pantallas de 基本情報管理 con parámetros de los datos: 200 para master y 403 para el resto.
 * Además, cualquier excepción que Laravel reporte. Termina con código 1 si hay problemas.
 */

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['app.debug' => false, 'crm.gapi_enabled' => false, 'mail.default' => 'log', 'queue.default' => 'sync']);

$cookies = [];
$exceptions = [];
$problems = [];
$app->make(ExceptionHandler::class)->reportable(function (Throwable $e) use (&$exceptions) {
    $exceptions[] = get_class($e).': '.mb_strimwidth($e->getMessage(), 0, 200, '…');
});

function pedir(string $uri): array
{
    global $kernel, $cookies;
    for ($i = 0; $i < 5; $i++) {
        $request = Request::create($uri, 'GET', [], $cookies, [], ['HTTP_HOST' => 'localhost']);
        $response = $kernel->handle($request);
        if ($response instanceof StreamedResponse) {
            ob_start();
            $response->sendContent();
            $content = (string) ob_get_clean();
        } else {
            $content = (string) $response->getContent();
        }
        $kernel->terminate($request, $response);
        foreach ($response->headers->getCookies() as $cookie) {
            $cookies[$cookie->getName()] = $cookie->getValue();
        }
        if (! $response->isRedirect()) {
            break;
        }
        $uri = (string) preg_replace('#^https?://[^/]+#', '', (string) $response->headers->get('Location'));
    }

    return ['status' => $response->getStatusCode(), 'content' => $content, 'uri' => $uri];
}

function entrar(string $loginId): bool
{
    global $kernel, $cookies;
    $cookies = [];
    Auth::guard('admin')->logout();
    $login = pedir('/system/login.php');
    preg_match('/name="_token" value="([^"]+)"/', $login['content'], $m);
    $pass = (string) DB::table('tb_staff')->where('login_id', $loginId)->where('disp_flg', '1')->value('login_pass');
    $request = Request::create('/system/login.php', 'POST', ['_token' => $m[1] ?? '', 'admin_id' => $loginId, 'admin_pass' => $pass, 'act' => 'login'], $cookies, [], ['HTTP_HOST' => 'localhost']);
    $response = $kernel->handle($request);
    $kernel->terminate($request, $response);
    foreach ($response->headers->getCookies() as $cookie) {
        $cookies[$cookie->getName()] = $cookie->getValue();
    }

    return str_ends_with((string) $response->headers->get('Location'), '/system/select.php');
}

function enlaces(string $html, string $base): array
{
    preg_match_all('/<a\s[^>]*href=["\']([^"\'#]+)["\']/i', $html, $m);

    return collect($m[1])->map(fn ($h) => html_entity_decode(trim($h)))
        ->filter(fn ($h) => $h !== '' && ! preg_match('/^(javascript:|mailto:|tel:|https?:)/i', $h))
        ->map(fn ($h) => str_starts_with($h, '/') ? $h : rtrim(dirname($base.'x'), '/').'/'.$h)
        ->filter(fn ($h) => str_starts_with($h, '/system/') && ! str_contains($h, 'logout'))
        ->unique()->values()->all();
}

$inGroup = fn (string $prefix) => DB::table('tb_staff')->join('tb_staff_group as g', 'g.cd', '=', 'tb_staff.tb_staff_group_cd')
    ->where('g.name', 'like', $prefix.'%')->where('tb_staff.disp_flg', '1')->orderByDesc('tb_staff.cd')->value('tb_staff.login_id');
$roles = array_filter([
    'master' => 'master', '店長' => 'tencho_umeda', '部分権限' => 'qa_partial',
    '閲覧のみ' => $inGroup('閲覧のみ'), '無効グループ' => $inGroup('無効グループ'),
]);

$shop = (int) DB::table('tb_shop')->where('disp_flg', '1')->orderByDesc('cd')->value('cd');
$deleted = (int) DB::table('tb_shop')->where('disp_flg', '9')->orderByDesc('cd')->value('cd');
$area = DB::table('tb_area')->where('disp_flg', '1')->whereNotNull('pid')->orderByDesc('cd')->first();
$group = (int) DB::table('tb_staff_group')->where('disp_flg', '1')->orderByDesc('cd')->value('cd');
$base = [
    '/system/category0/index.php', '/system/category0/config/config.php', '/system/category0/config/features_config.php',
    '/system/category0/config/authority.php', "/system/category0/config/ajax_group_authority.php?gcd={$group}",
    '/system/category0/config/bookmark.php', '/system/category0/config/bookmark_list.php', '/system/category0/config/area.php',
    "/system/category0/config/area.php?pid={$area?->pid}", "/system/category0/config/area_edit.php?upflg=update&area_cd={$area?->cd}&pid={$area?->pid}",
    "/system/category0/config/area_confirm.php?del_cd={$area?->cd}&pid={$area?->pid}",
    '/system/category0/shop/shop_list.php', '/system/category0/shop/shop_list.php?disp_flg=all&kensu=100',
    "/system/category0/shop/shop_detail.php?shop_cd={$shop}", "/system/category0/shop/shop_detail.php?shop_cd={$deleted}",
    "/system/category0/shop/shop_new.php?shop_cd={$shop}", '/system/category0/shop/shop_category.php',
];

foreach ($roles as $type => $loginId) {
    if (! entrar($loginId)) {
        $problems[] = "{$type}: no entra ({$loginId})";

        continue;
    }
    $select = pedir('/system/select.php');
    $pages = ['/system/select.php' => $select['content']];
    foreach (enlaces($select['content'], '/system/') as $tab) {
        if (preg_match('#^/system/category\d+/?(index\.php)?$#', $tab)) {
            $r = pedir($tab);
            $pages[$tab] = $r['content'];
            if ($r['status'] !== 200) {
                $problems[] = "{$type}: {$r['status']} {$tab}";
            }
        }
    }
    $links = collect($pages)->flatMap(fn ($html, $url) => enlaces($html, $url))->unique()->values();
    foreach ($links as $link) {
        $r = pedir($link);
        if (in_array($r['status'], [403, 404], true) || $r['status'] >= 500) {
            $problems[] = "{$type}: {$r['status']} {$link}";
        }
    }
    foreach ($base as $url) {
        $r = pedir($url);
        $expected = $type === 'master' ? 200 : 403;
        if ($r['status'] !== $expected) {
            $problems[] = "{$type}: {$r['status']} (esperado {$expected}) {$url}";
        }
    }
    printf("%-8s %-14s %3d enlaces de menú y %d pantallas de 基本情報管理\n", $type, $loginId, $links->count(), count($base));
}

printf("\nstaff r*: %d; tiendas: %d\n", DB::table('tb_staff')->where('login_id', 'like', 'r%')->count(), DB::table('tb_shop')->count());
foreach (array_merge($problems, array_map(fn ($e) => "excepción: {$e}", $exceptions)) as $line) {
    echo "PROBLEMA {$line}\n";
}
echo $problems || $exceptions ? "\nCON PROBLEMAS\n" : "\nsin problemas\n";
exit($problems || $exceptions ? 1 : 0);
