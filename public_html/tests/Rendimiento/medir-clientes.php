<?php

/**
 * Medición de rendimiento de S2 (fase de endurecimiento, tarea B): 顧客管理, 売上管理, 予約管理 y 勤怠. Uso:
 *   bash scripts/en-docker.sh php -d memory_limit=1G tests/Rendimiento/medir-clientes.php [filtro]
 * Antes: VolumenSeeder (S2) y, para 勤怠, OperacionesVolumenSeeder (S5) en la BD de desarrollo del worktree.
 * Mismo método que medir-operaciones.php (S5): kernel HTTP, una petición de calentamiento y la medida;
 * tiempo, consultas, la más lenta, memoria pico y tamaño de la respuesta. Entra con la sesión del master.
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
config(['app.debug' => false]);
// Una consulta de más de 60 s sale como error (500) en vez de colgar la medición
DB::statement("SET statement_timeout = '60s'");
$cookies = [];

function pedir(string $method, string $uri, array $params = [], ?string $body = null, array $server = []): array
{
    global $kernel, $cookies;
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

function medir(string $label, string $method, string $uri, array $params = []): void
{
    global $filtro;
    if ($filtro !== '' && ! str_contains($label, $filtro)) {
        return;
    }
    pedir($method, $uri, $params); // calentamiento (caché de esquema, vistas compiladas)
    $r = pedir($method, $uri, $params);
    printf("%-40s %3d %8.1f ms %5d q %7.1f MB %9d B | lenta %7.1f ms: %s\n", $label, $r['status'], $r['ms'], $r['q'],
        $r['mem'] / 1048576, $r['len'], $r['slow']['time'] ?? 0, mb_strimwidth(preg_replace('/\s+/', ' ', $r['slow']['query'] ?? ''), 0, 140, '…'));
}

// ---------------------------------------------------------------- datos de referencia
$top = DB::selectOne('SELECT user_cd, count(*) AS n FROM tb_raiten_rireki GROUP BY user_cd ORDER BY n DESC LIMIT 1');
$cust = DB::table('tb_customer')->where('cd', $top->user_cd)->first(['cd', 'tb_shop_cd', 'kojin_mobile']);
$shop = (int) DB::table('tb_shop')->where('disp_flg', '1')->orderBy('cd')->value('cd');
$staff = (int) DB::table('tb_customer_sub')->where('tb_search_form_cd', -1)->where('int_data', $shop)->value('array_data');
$hoy = now('Asia/Tokyo');
printf("socio cd=%d visitas=%d tienda=%d staff=%d\n", $cust->cd, $top->n, $shop, $staff);

$login = pedir('GET', '/system/login.php');
preg_match('/name="_token" value="([^"]+)"/', $login['content'], $m);
$master = DB::table('tb_staff')->where('login_id', 'master')->first(['login_pass']);
$r = pedir('POST', '/system/login.php', ['_token' => $m[1] ?? '', 'admin_id' => 'master', 'admin_pass' => $master->login_pass, 'act' => 'login']);
printf("login master: %d → %s\n\n", $r['status'], $r['location']);
$csrf = preg_match('/name="csrf-token" content="([^"]+)"/', pedir('GET', '/system/category1/karute_menu/staff_total.php')['content'], $mm) ? $mm[1] : '';
printf("csrf: %s

", $csrf === '' ? 'NO' : 'ok');

// ---------------------------------------------------------------- 顧客管理
$lista = '/system/category1/customer/customer_list.php';
$uniqid = function (array $filtros) use ($lista): string {
    $r = pedir('GET', $lista, ['act' => 'up'] + $filtros);

    return preg_match('/name="search_uniqid" value="([^"]+)"/', $r['content'], $mm) ? $mm[1] : '';
};
$todos = $uniqid([]);
$muchas = $uniqid(['search_rireki_type_flg' => '5', 'search_rireki_times' => '10']);
medir('顧客検索 todos (act=up)', 'GET', $lista, ['act' => 'up']);
medir('顧客検索 todos p.2', 'GET', $lista, ['se_flg' => '1', 'search_uniqid' => $todos, 'page' => '2']);
medir('顧客検索 todos p.2000', 'GET', $lista, ['se_flg' => '1', 'search_uniqid' => $todos, 'page' => '2000']);
medir('顧客検索 email LIKE', 'GET', $lista, ['act' => 'up', 'email1' => 'vol123']);
medir('顧客検索 tienda', 'GET', $lista, ['act' => 'up', 'tb_shop_cd' => $shop]);
medir('顧客検索 来店 1年 >=10', 'GET', $lista, ['act' => 'up', 'search_rireki_type_flg' => '5', 'search_rireki_times' => '10']);
medir('顧客検索 平均会計 >=5000', 'GET', $lista, ['act' => 'up', 'search_kaikei_kingaku1' => '5000']);
medir('顧客 CSV standard todos', 'GET', '/system/category1/customer/csv_download.php', ['search_uniqid' => $todos]);
medir('顧客 CSV DM todos', 'GET', '/system/category1/customer/csv_download_ex02.php', ['search_uniqid' => $todos]);
medir('顧客 CSV standard 来店>=10', 'GET', '/system/category1/customer/csv_download.php', ['search_uniqid' => $muchas]);
foreach (['', '8', '9', '10', '11', '12', '13', '14'] as $tab) {
    medir("ficha tab {$tab}", 'GET', '/system/category1/customer/customer_detail.php', ['kaiin_cd' => $cust->cd] + ($tab === '' ? [] : ['tab' => $tab]));
}
medir('来店処理 (pantalla)', 'GET', '/system/category1/customer/customer_search.php');
medir('来店処理 tel', 'POST', '/system/category1/inc/ajax_search_kaiin.php', ['_token' => $csrf, 'tel' => substr((string) $cust->kojin_mobile, -4)]);
medir('来店履歴 ajax_raiten_list', 'POST', '/system/category1/inc/ajax_raiten_list.php', ['_token' => $csrf, 'kaiin_cd' => $cust->cd]);
medir('ポイント履歴 (todo)', 'GET', '/system/category1/customer/point_history.php');
medir('ポイント履歴 CSV', 'GET', '/admin/clientes/point-history/csv');
medir('顧客情報集計', 'GET', '/admin/clientes/statistics');
medir('集計 model1', 'GET', '/system/category1/shukei/model1.php');
medir('集計 model2', 'GET', '/system/category1/shukei/model2.php');
medir('集計 point1', 'GET', '/system/category1/shukei/point1.php');
medir('集計 stamp1', 'GET', '/system/category1/shukei/stamp1.php');
medir('集計 point2 mes', 'GET', '/system/category1/shukei/point2.php', ['kikan_type' => '1']);
medir('集計 point2 años', 'GET', '/system/category1/shukei/point2.php', ['kikan_type' => '3']);
medir('csv出力 来店 (pantalla)', 'GET', '/system/category1/shukei/customerDataOutPut.php');
medir('ランク一覧', 'GET', '/system/category1/rank/customer_rank_list.php');

// ---------------------------------------------------------------- 売上管理
$mes = [$hoy->copy()->subMonth()->format('Y/m/d'), $hoy->format('Y/m/d')];
$ano = [$hoy->copy()->subYear()->format('Y/m/d'), $hoy->format('Y/m/d')];
medir('売上データ削除 lista', 'GET', '/system/category1/karute_menu/karute_delete_list.php', ['shop' => $shop]);
medir('売上データ削除 p.500', 'GET', '/system/category1/karute_menu/karute_delete_list.php', ['shop' => $shop, 'page' => '500']);
medir('スタッフ別集計 1 mes', 'POST', '/system/category1/karute_menu/ajax_staffTotal.php', ['_token' => $csrf, 'staff_cd' => $staff, 'date1' => $mes[0], 'date2' => $mes[1]]);
medir('スタッフ別集計 1 año', 'POST', '/system/category1/karute_menu/ajax_staffTotal.php', ['_token' => $csrf, 'staff_cd' => $staff, 'date1' => $ano[0], 'date2' => $ano[1]]);
medir('日報 1 mes tienda', 'POST', '/system/category1/karute_menu/ajax_report.php', ['_token' => $csrf, 'shop_cd' => $shop, 'date1' => $mes[0], 'date2' => $mes[1]]);
medir('日報 1 año 全店舗', 'POST', '/system/category1/karute_menu/ajax_report.php', ['_token' => $csrf, 'shop_cd' => '-1', 'date1' => $ano[0], 'date2' => $ano[1]]);
medir('売上データ作成 (pantalla)', 'GET', '/system/category1/karute_menu/karute_new.php', ['shop' => $shop]);

// ---------------------------------------------------------------- 予約管理
// Un día con reservas: el VolumenSeeder no abre franjas los martes (火曜定休)
$dia = $hoy->isTuesday() ? $hoy->copy()->addDay() : $hoy;
$d = $dia->format('Ymd');
medir('予約表 día', 'GET', '/system/category9/yoyaku/time_table.php', ['d' => $d, 'shop' => $shop]);
medir('予約表 月間', 'GET', '/system/category9/yoyaku/time_table.php', ['ichiran' => '1', 'date' => $hoy->format('Y-m'), 'shop' => $shop]);
medir('予約表 週間', 'GET', '/system/category9/yoyaku/time_table.php', ['ichiran' => '2', 'date' => $hoy->format('o-\WW'), 'shop' => $shop]);
$staffYoyaku = (int) DB::table('tb_yoyaku_uketsuke_day as u')->join('tb_staff as s', 's.cd', '=', 'u.tb_staff_cd')->where('s.shop_cd', $shop)->orderByDesc('u.cd')->value('u.tb_staff_cd');
medir('予約表 スタッフ別', 'GET', '/system/category9/yoyaku/time_table_staff.php', ['staff' => $staffYoyaku, 'd' => $d]);
medir('新規予約リスト', 'POST', '/system/category9/yoyaku/ajax_loadNewYoyakuList.php', ['_token' => $csrf, 'tb_shop_cd' => $shop, 'type' => '1']);
medir('店舗毎予約数', 'GET', '/system/category9/yoyaku/view_shop.php', ['d' => $d]);
medir('予約一覧 calendario', 'GET', '/system/category9/yoyaku/yoyaku_list_calendar.php', ['shop' => $shop]);
medir('予約一覧出力 print', 'GET', '/system/category9/yoyaku/print/yoyaku_list_print.php', ['shop' => $shop, 'd' => $d]);
medir('予約 CSV', 'GET', '/system/category9/yoyaku/print/csv_download.php', ['shop' => $shop, 'd' => $d]);

// ---------------------------------------------------------------- 勤怠 (con OperacionesVolumenSeeder)
medir('勤怠一覧 calendario', 'GET', '/admin/operaciones/working/calendar', ['shop' => $shop]);
medir('勤怠 スタッフ一覧 (monthly)', 'GET', '/admin/operaciones/working/monthly');
medir('勤怠集計一覧 (totals)', 'GET', '/admin/operaciones/working/totals');
medir('勤怠 CSV', 'GET', '/admin/operaciones/working/csv', ['shop' => $shop, 'yy' => $hoy->year, 'mm' => $hoy->format('m')]);

// ---------------------------------------------------------------- csv出力 (来店 CSV): búsqueda vacía = todas las visitas
pedir('POST', '/system/category1/shukei/customerDataOutPut.php', ['_token' => $csrf, 'mode' => 'search']);
medir('来店 CSV bloque 1000', 'POST', '/system/category1/shukei/customerDataOutPut.php', ['_token' => $csrf, 'mode' => 'csv', 'page' => '0', 'view' => '1000']);
medir('来店 CSV bloque 5000', 'POST', '/system/category1/shukei/customerDataOutPut.php', ['_token' => $csrf, 'mode' => 'csv', 'page' => '0', 'view' => '5000']);
if (($argv[2] ?? '') === 'todo') {
    medir('来店 CSV todas las visitas', 'POST', '/system/category1/shukei/customerDataOutPut.php', ['_token' => $csrf, 'mode' => 'csv']);
}
