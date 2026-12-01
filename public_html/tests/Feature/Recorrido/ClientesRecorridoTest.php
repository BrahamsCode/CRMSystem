<?php

require_once __DIR__ . '/../Nucleo/helpers.php';
require_once __DIR__ . '/helpers.php';

use Database\Seeders\Aleatorio\ClientesAleatorioSeeder;
use Database\Seeders\AleatorioSeeder;
use Database\Seeders\Demo\NucleoDemoSeeder;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Routing\Route as RouteItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Fase de pruebas con datos aleatorios (S2, tarea B; Doc/planificacion/fase-pruebas-aleatorias.md): backup mínimo,
// DemoSeeder y datos aleatorios del núcleo (seedNucleoAleatorio de S1) + ClientesAleatorioSeeder, con una semilla al
// azar que se imprime (CRM_SEED la repite: bash scripts/en-docker.sh env CRM_SEED=<n> php artisan test --filter=…).

/** Siembra el núcleo y los datos aleatorios de S2; devuelve la semilla */
function recorridoSembrar(int $customers = 60, int $reservations = 60): int
{
    $seed = seedNucleoAleatorio();
    ClientesAleatorioSeeder::$customers = $customers;
    ClientesAleatorioSeeder::$reservations = $reservations;
    test()->seed(ClientesAleatorioSeeder::class);
    fwrite(STDERR, "\n[ClientesRecorrido] semilla {$seed} (CRM_SEED={$seed} la repite)\n");

    return $seed;
}

/** Rutas GET del grupo (clientes, ventas, reservas; sin r/ ni reserve/ ni los archivos subidos) */
function recorridoRutasGet(): array
{
    $prefixes = ['admin.clientes.', 'admin.ventas.', 'admin.reservas.', 'legacy.clientes.', 'legacy.reservas.', 'legacy.ventas.'];

    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RouteItem $r) => in_array('GET', $r->methods(), true)
            && collect($prefixes)->contains(fn ($p) => str_starts_with((string) $r->getName(), $p))
            && ! str_contains($r->uri(), '{file}'))
        ->values()->all();
}

/**
 * Elige una fila al azar con la semilla de mt_rand: inRandomOrder() en PostgreSQL compila a RANDOM() e ignora
 * CRM_SEED. Ordena por $key para que la misma semilla elija siempre la misma fila.
 */
function recorridoAzar(\Illuminate\Database\Query\Builder $query, string $key, array $columns = ['*']): ?object
{
    $rows = $query->orderBy($key)->get($columns);

    return $rows->isEmpty() ? null : $rows[mt_rand(0, $rows->count() - 1)];
}

/** Valores reales de los parámetros de ruta y de la consulta, sacados de los datos sembrados */
function recorridoValores(): array
{
    $customer = recorridoAzar(DB::table('tb_customer')->where('email1', 'like', 'rnd%')->where('disp_flg', '1')
        ->whereExists(fn ($q) => $q->from('tb_raiten_rireki')->whereColumn('user_cd', 'tb_customer.cd')), 'cd', ['cd'])?->cd
        ?? DB::table('tb_customer')->value('cd');
    $slot = recorridoAzar(DB::table('tb_yoyaku as y')->join('tb_yoyaku_uketsuke_day as d', 'd.cd', '=', 'y.tb_yoyaku_uketsuke_day_cd')
        ->where('y.disp_flg', '1'), 'y.cd', ['y.cd', 'd.moushikomi_date', 'd.tb_staff_cd']);

    return [
        'customer' => $customer,
        'karte' => DB::table('tb_karute')->where('tb_customer_cd', $customer)->value('cd') ?? DB::table('tb_karute')->value('cd') ?? 1,
        'photo' => DB::table('tb_photo_album')->where('tb_customer_cd', $customer)->value('cd') ?? DB::table('tb_photo_album')->value('cd') ?? 1,
        'category' => DB::table('tb_search_cate')->where('category', 'category1')->value('cd') ?? 1,
        'field' => DB::table('tb_search_form')->where('category', 'category1')->value('cd') ?? 1,
        'type' => 'kingaku',
        'rank' => DB::table('tb_kingaku_rank_master')->value('cd') ?? 1,
        'product' => recorridoAzar(DB::table('sales_items'), 'cd', ['cd'])?->cd ?? 1,
        'reservation' => recorridoAzar(DB::table('tb_reserve'), 'cd', ['cd'])?->cd ?? 1,
        'yoyaku' => $slot?->cd ?? 1,
        'date' => $slot?->moushikomi_date ?? now('Asia/Tokyo')->format('Y/m/d'),
        'staff' => $slot?->tb_staff_cd ?? 1,
    ];
}

function recorridoUri(RouteItem $route, array $v): string
{
    $uri = '/' . $route->uri();
    $uri = str_replace('{cd}', (string) (str_contains($uri, 'ranks') ? $v['rank'] : $v['product']), $uri);

    return preg_replace_callback('/\{(\w+)\??\}/', fn ($m) => (string) ($v[$m[1]] ?? 1), $uri);
}

/** Consulta con datos: cd del registro propio de cada módulo, fecha y empleado de una reserva, página 2 */
function recorridoConsulta(string $uri, array $v): array
{
    $cd = match (true) {
        str_contains($uri, 'category3/reservation') || str_contains($uri, 'reservas/simple') => $v['reservation'],
        str_contains($uri, 'reservas') || str_contains($uri, 'category9') => $v['yoyaku'],
        str_contains($uri, 'biyou/karute') || str_contains($uri, 'kartes') => $v['karte'],
        str_contains($uri, 'category2') || str_contains($uri, 'products') => $v['product'],
        default => $v['customer'],
    };
    [$y, $m, $d] = explode('/', $v['date']) + [null, null, null];

    return ['cd' => $cd, 'kaiin_cd' => $v['customer'], 'customer_cd' => $v['customer'], 'date' => $v['date'], 'ymd' => $v['date'],
        'year' => $y, 'month' => $m, 'day' => $d, 'staff_cd' => $v['staff'], 'page' => 2];
}

/** ¿El empleado conectado pasa los `can:` de la ruta? (como Authorize: los argumentos entre comillas son literales) */
function recorridoPermitida(RouteItem $route, array $v): bool
{
    $staff = Auth::guard('admin')->user();
    foreach ($route->gatherMiddleware() as $middleware) {
        if (! is_string($middleware) || ! str_starts_with($middleware, 'can:')) {
            continue;
        }
        $parts = explode(',', substr($middleware, 4));
        $ability = array_shift($parts);
        $args = array_map(fn ($a) => trim($a, " '\""), $parts);
        if (! Gate::forUser($staff)->allows($ability, $args)) {
            return false;
        }
    }

    return recorridoPermitidaPorControlador($route->uri(), $v);
}

/** Permisos que el controlador comprueba dentro (no están en el middleware de la ruta) */
function recorridoPermitidaPorControlador(string $uri, array $v): bool
{
    $staff = Auth::guard('admin')->user();
    $gate = fn (string $ability, array $args = []) => Gate::forUser($staff)->allows($ability, $args);
    $shop = (int) (session('shop_cd') ?? $staff->shop_cd);

    return match (true) {
        // Mantenimiento (CSVインポート, su plantilla y el volcado de maestras): IP de desarrollo o login de soporte
        (bool) preg_match('#clientes/(import|table-export)$|customer/(csv_import|csv_export|csv_download_template)\.php$#', $uri) => $gate('nucleo.maintenance'),
        (bool) preg_match('#clientes/export$|customer/csv_download(_ex02)?\.php$#', $uri) => $gate('kengen', [1002, 1]),
        (bool) preg_match('#clientes/create$|customer_new\.php$#', $uri) => $gate('kengen', [1001, 2]),
        (bool) preg_match('#clientes/\{customer\}/edit$#', $uri) => $gate('kengen', [1001, 3]),
        // カルテ: sin master, solo las de la tienda de la sesión
        (bool) preg_match('#kartes/\{karte\}/edit$#', $uri) => $staff->isMaster()
            || (int) DB::table('tb_karute')->where('cd', $v['karte'])->value('tb_shop_cd') === $shop,
        default => true,
    };
}

/**
 * GET de todas las rutas del grupo, sin y con datos en la consulta. Devuelve los fallos: 500, error en el log,
 * respuesta en streaming que revienta, 403 que no toca o que falta (según los `can:` de la ruta) y echar al login.
 */
function recorridoRecorrer(): array
{
    $errors = [];
    Event::listen(MessageLogged::class, function (MessageLogged $e) use (&$errors) {
        if (in_array($e->level, ['error', 'critical', 'alert', 'emergency'], true)) {
            $errors[] = mb_substr($e->message, 0, 300);
        }
    });

    $failures = [];
    $v = recorridoValores();
    foreach (recorridoRutasGet() as $route) {
        $uri = recorridoUri($route, $v);
        $allowed = recorridoPermitida($route, $v);
        foreach ([[], recorridoConsulta($uri, $v)] as $query) {
            $errors = [];
            $url = $uri . ($query ? '?' . http_build_query($query) : '');
            $response = test()->get($url);
            $status = $response->getStatusCode();
            if ($response->baseResponse instanceof StreamedResponse) {
                try {
                    $response->streamedContent();
                } catch (Throwable $e) {
                    $failures[] = "{$url}: streaming " . $e->getMessage();
                }
            }
            if ($status >= 500) {
                $failures[] = "{$url}: {$status} " . mb_substr((string) $response->exception?->getMessage(), 0, 200);
            } elseif ($errors) {
                $failures[] = "{$url}: log " . implode(' | ', $errors);
            }
            // Sin permiso: 403, o redirección (p. ej. 顧客新規登録 con cd vuelve a la ficha); nunca la pantalla
            if (! $allowed && $status === 200) {
                $failures[] = "{$url}: sin permiso y responde {$status}";
            }
            if ($allowed && $status === 403) {
                $failures[] = "{$url}: con permiso y responde 403";
            }
            if ($status === 302 && str_contains((string) $response->headers->get('Location'), 'login.php')) {
                $failures[] = "{$url}: echa al login";
            }
        }
    }

    return $failures;
}

beforeEach(function () {
    Storage::set('public', Storage::createLocalDriver(['root' => sys_get_temp_dir() . '/rnd-public-' . uniqid('', true)]));
});

it('el seeder aleatorio siembra todos los casos y se puede repetir sin choques', function () {
    $seed = recorridoSembrar();
    $first = DB::table('tb_customer')->where('email1', 'like', 'rnd%@example.com')->count();

    $customers = DB::table('tb_customer')->where('email1', 'like', 'rnd%@example.com')->get();
    expect($first)->toBe(60, "semilla {$seed}")
        ->and($customers->pluck('type')->unique()->sort()->values()->all())->toBe(['個人', '法人'])
        ->and($customers->pluck('disp_flg')->unique()->sort()->values()->all())->toBe(['1', '9'])
        ->and($customers->pluck('mailmaga_flg')->unique()->sort()->values()->all())->toBe(['0', '1', '9'])
        ->and($customers->pluck('touroku_kubun')->unique()->sort()->values()->all())->toBe(['0', '1', '2'])
        ->and($customers->pluck('tb_shop_cd')->unique()->count())->toBe(DB::table('tb_shop')->where('disp_flg', '1')->count())
        ->and($customers->contains(fn ($c) => mb_strlen((string) $c->add) === 255))->toBeTrue()
        ->and($customers->contains(fn ($c) => preg_match('/[ｦ-ﾟ]/u', (string) $c->name_kana)))->toBeTrue()
        ->and($customers->contains(fn ($c) => str_contains((string) $c->name, '𠮷') || str_contains((string) $c->name, '髙') || str_contains((string) $c->name, '﨑')
            || str_contains((string) $c->name, '邉') || str_contains((string) $c->name, '齋') || str_contains((string) $c->name, '濵')))->toBeTrue()
        ->and($customers->contains(fn ($c) => str_ends_with((string) $c->kojin_birth, '/02/29')))->toBeTrue()
        ->and($customers->contains(fn ($c) => $c->paid_member_flg == 2))->toBeTrue()
        // Teléfonos del socio sin -, ー, * ni / (replace_tel del alta del legacy; el CTI busca el número exacto)
        ->and($customers->filter(fn ($c) => preg_match('/[-ー*\/]/u', $c->tel . $c->kojin_mobile . $c->fax . $c->tantou_tel . $c->tantou_fax))->count())->toBe(0);

    expect(DB::table('tb_raiten_rireki')->where('raiten_hiduke', '2024/02/29')->exists())->toBeTrue()
        ->and(DB::table('tb_raiten_rireki')->whereIn('raiten_hiduke', ['2024/12/31', '2025/12/31'])->exists())->toBeTrue()
        ->and(DB::table('tb_customer_sub')->where('tb_search_cate_cd', -1)->where('tb_search_form_cd', -5)->where('rank', 0)->exists())->toBeTrue()
        ->and(DB::table('tb_point_log')->count())->toBeGreaterThan(0)
        ->and(DB::table('tb_stamp_log')->count())->toBeGreaterThan(0)
        ->and(DB::table('tb_karute')->count())->toBeGreaterThan(0)
        ->and(DB::table('sales_items')->count())->toBe(8)
        ->and(DB::table('tb_yoyaku')->pluck('entry_type')->unique()->count())->toBeGreaterThanOrEqual(3)
        ->and(DB::table('tb_yoyaku')->where('disp_flg', '1')->exists())->toBeTrue()
        ->and(DB::table('tb_reserve')->pluck('reserve_flg')->unique()->count())->toBeGreaterThanOrEqual(2)
        ->and(DB::table('tb_setsubi')->count())->toBeGreaterThan(0);

    // Segunda ejecución con otra semilla: añade, sin repetir cd
    AleatorioSeeder::useSeed($seed + 1);
    ClientesAleatorioSeeder::$customers = 30;
    $this->seed(ClientesAleatorioSeeder::class);

    foreach (['tb_customer', 'tb_raiten_rireki', 'tb_customer_sub', 'tb_point_log', 'tb_stamp_log', 'tb_karute', 'tb_yoyaku', 'tb_reserve'] as $table) {
        expect(DB::table($table)->count())->toBe(DB::table($table)->distinct()->count('cd'), "{$table} semilla {$seed}");
    }
    expect(DB::table('tb_customer')->where('email1', 'like', 'rnd%@example.com')->count())->toBe(90);
});

dataset('roles', [
    'master' => ['master', 'secreto1'],
    '店長 (梅田店)' => ['tencho_umeda', NucleoDemoSeeder::DEMO_PASSWORD],
    'staff con permisos limitados' => ['qa_partial', NucleoDemoSeeder::LIMITED_PASSWORD],
]);

it('recorre todas las rutas GET de clientes, ventas y reservas sin 500 y con 403 donde toca', function (string $login, string $password) {
    $seed = recorridoSembrar();
    loginAs($login, $password)->assertRedirect();
    expect(Auth::guard('admin')->check())->toBeTrue();

    $failures = recorridoRecorrer();

    expect($failures)->toBe([], "semilla {$seed}, {$login}");
})->with('roles');

/** Socio sembrado de cada caso límite (los primeros de la ejecución: rnd1… = ClientesAleatorioSeeder::CASES) */
function recorridoSociosPorCaso(): array
{
    $result = [];
    foreach (ClientesAleatorioSeeder::CASES as $i => $case) {
        $result[$case] = DB::table('tb_customer')->where('email1', 'like', 'rnd' . ($i + 1) . '.%@example.com')->value('cd');
    }

    return array_filter($result);
}

/** Respuesta sin 500 ni error en el log; devuelve el HTML (o el contenido en streaming) */
function recorridoSinError(string $method, string $url, array $data = []): string
{
    $errors = [];
    Event::listen(MessageLogged::class, function (MessageLogged $e) use (&$errors) {
        if (in_array($e->level, ['error', 'critical', 'alert', 'emergency'], true)) {
            $errors[] = $e->message;
        }
    });
    $response = test()->{$method}($url, $data);
    expect($response->getStatusCode())->toBeLessThan(500, "{$url}: " . $response->exception?->getMessage())
        ->and($errors)->toBe([], $url);

    return $response->baseResponse instanceof StreamedResponse ? $response->streamedContent() : (string) $response->getContent();
}

/** 予約フォーム設定 (tb_koumoku, configuración del backup): お名前 y 電話番号 obligatorios */
function recorridoCamposReserva(): void
{
    $koumoku = fn (int $cd, string $field, string $name, string $check = '') => ['cd' => $cd, 'system_cate' => '9', 'tb_name' => 'tb_yoyaku',
        'tb_koumoku' => $field, 'tb_koumoku_name' => $name, 'koumoku_disp' => '1', 'koumoku_check' => $check, 'rank' => $cd];
    DB::table('tb_koumoku')->insert([$koumoku(1, 'name', 'お名前', '1'), $koumoku(2, 'name_kana', 'フリガナ'), $koumoku(3, 'tel', '電話番号', '1'),
        $koumoku(4, 'mail', 'メールアドレス')]);
}

it('ficha: cada caso límite con sus 14 pestañas, edición, popup, borrar y recuperar', function () {
    $seed = recorridoSembrar(40, 20);
    loginAs('master', 'secreto1');

    foreach (recorridoSociosPorCaso() as $case => $cd) {
        $row = DB::table('tb_customer')->where('cd', $cd)->first();
        $html = recorridoSinError('get', route('admin.clientes.show', $cd));
        // El nombre sale escapado (emoji, kanji fuera de JIS y textos de 255 caracteres incluidos)
        expect(str_contains($html, e(mb_substr((string) $row->name, 0, 20))))->toBeTrue("semilla {$seed}, caso {$case}");
        foreach (range(1, 14) as $tab) {
            recorridoSinError('get', route('admin.clientes.show', [$cd, 'tab' => $tab]));
        }
        recorridoSinError('get', route('admin.clientes.edit', $cd));
        recorridoSinError('get', "/system/category1/inc/customer_detail.php?kaiin_cd={$cd}&wintype=no_headers");
        recorridoSinError('get', "/system/category1/customer/customer_detail.php?kaiin_cd={$cd}");
    }
    expect(recorridoSociosPorCaso())->toHaveCount(count(ClientesAleatorioSeeder::CASES));

    // 法人: la pestaña de datos enseña los de empresa
    $houjin = recorridoSociosPorCaso()['houjin'];
    expect(recorridoSinError('get', route('admin.clientes.show', [$houjin, 'tab' => 2])))
        ->toContain(e((string) DB::table('tb_customer')->where('cd', $houjin)->value('daihyousha_name')));

    // Borrar y recuperar un socio activo
    $cd = recorridoAzar(DB::table('tb_customer')->where('email1', 'like', 'rnd%')->where('disp_flg', '1'), 'cd', ['cd'])?->cd;
    $this->delete(route('admin.clientes.destroy', $cd), ['delete_flg' => 'del', 'customer_cd' => $cd])->assertOk()->assertSee('削除中です。');
    expect(DB::table('tb_customer')->where('cd', $cd)->value('disp_flg'))->toBe('9');
    $this->post(route('admin.clientes.restore', $cd), ['delete_flg' => 'recover'])->assertOk()->assertSee('復元中です。');
    expect(DB::table('tb_customer')->where('cd', $cd)->value('disp_flg'))->toBe('1', "semilla {$seed}");
});

it('POST principales con datos aleatorios válidos e inválidos: alta, カルテ, venta, reserva y reserva simple', function () {
    $seed = recorridoSembrar(40, 40);
    recorridoCamposReserva();
    loginAs('master', 'secreto1');
    $f = fake('ja_JP');
    $msg = "semilla {$seed}";

    // 顧客新規登録: válido (kana de medio ancho, kanji fuera de JIS, dirección de 255, 29/02) e inválido (郵便番号)
    $email = 'alta' . mt_rand(1, 999999) . '@example.com';
    $alta = [
        'id' => '1199' . mt_rand(100, 999), 'kanri_id' => '', 'tb_shop_cd' => '1', 'type' => '個人',
        'name_kana' => mb_convert_kana('ヤマダ ハナコ', 'k'), 'name' => '𠮷田 ' . $f->firstName(), 'zip' => '5300001', 'pref' => '大阪府',
        'add' => str_repeat('梅', 255), 'add_kana' => '', 'add_number' => '1-1', 'add_build_kana' => '', 'add_build' => '',
        'tel' => '06-1234-5678', 'fax' => '', 'email1' => $email, 'email2' => '', 'kojin_birth_y' => '2000', 'kojin_birth_m' => '2',
        'kojin_birth_d' => '29', 'kojin_sex' => '女性', 'kojin_bloodtype' => 'A', 'kojin_mobile' => '090-1111-2222', 'kojin_mail' => '',
        'job' => '', 'kinmusaki_name_kana' => '', 'kinmusaki_name' => '', 'kinmusaki_gyoushu' => '', 'kinmusaki_tel' => '', 'kinmusaki_fax' => '',
        'mailmaga_flg' => (string) mt_rand(0, 1), 'mailmaga_email_type' => 'パソコン', 'tb_customer_group_cd' => '', 'tb_raiten_douki_master_cd' => '',
        'bikou' => 'メモ 😊', 'searchKaiin_cd' => '', 'searchKaiin_name' => '', 'login_pass' => '1234',
        'touroku_kubun' => '2', 'customer_cd' => '', 'kaiin_cd' => '', 'act' => 'new',
    ];
    $alta['login_id'] = $alta['id'];
    $this->post(route('admin.clientes.store'), ['zip' => 'abc', 'email1' => 'malo-' . $email] + $alta)->assertOk()->assertSee('class="Ng"', false);
    $this->post(route('admin.clientes.store'), $alta)->assertRedirect();
    $nuevo = DB::table('tb_customer')->where('email1', $email)->first();
    expect($nuevo)->not->toBeNull($msg)
        ->and($nuevo->kojin_birth)->toBe('2000/02/29')
        ->and(mb_strlen($nuevo->add))->toBe(255)
        ->and(DB::table('tb_customer')->where('email1', 'malo-' . $email)->exists())->toBeFalse();

    // カルテ: inválida (fecha imposible) y válida (29/02)
    $sejutsu = DB::table('tb_sejutsu_cate')->where('disp_flg', '1')->value('cd');
    $this->post(route('admin.clientes.kartes.store', $nuevo->cd), ['tb_shop_cd' => '1', 'hiduke' => '2026/02/30', 'tb_sejutsu_cate_cd' => (string) $sejutsu, 'act' => 'up'])
        ->assertOk()->assertSee('※2026/02/30は不適切な形式です。');
    $this->post(route('admin.clientes.kartes.store', $nuevo->cd), ['tb_shop_cd' => '1', 'hiduke' => '2024/02/29', 'tb_sejutsu_cate_cd' => (string) $sejutsu,
        'comment' => $f->realText(100) . ' ✨', 'kaiin_cd' => $nuevo->cd, 'tab' => '5', 'act' => 'up'])->assertOk()->assertSee('登録中です。');
    expect(DB::table('tb_karute')->where('tb_customer_cd', $nuevo->cd)->count())->toBe(1, $msg);

    // 売上データ作成: inválida (割引 mayor que el total) y válida con un menú de la tienda 1
    $menus = DB::table('tb_karute_menu')->where('tb_shop_cd', 1)->where('disp_flg', '1')->where('kingaku', '>', 0)->pluck('cd')->all();
    $staff = DB::table('tb_staff')->where('shop_cd', 1)->where('disp_flg', '1')->value('cd');
    $venta = ['update_date' => now('Asia/Tokyo')->format('Y/m/d'), 'shop' => 1, 'kaiin_cd' => (string) $nuevo->cd, 'staff_cd' => (string) $staff,
        'menu_cd' => [$menus[array_rand($menus)]]];
    $this->post(route('admin.ventas.sales.store'), ['add_record_verify' => (string) mt_rand(1, PHP_INT_MAX), 'otherWaribikiValue' => '9999999', 'otherWaribikiType' => '2'] + $venta)
        ->assertOk()->assertSee('合計の値がマイナスのため登録出来ません。');
    $this->post(route('admin.ventas.sales.store'), ['add_record_verify' => (string) mt_rand(1, PHP_INT_MAX)] + $venta)->assertRedirect();
    $total = DB::table('tb_customer_sub')->where('tb_customer_cd', $nuevo->cd)->where('tb_search_form_cd', -5)->value('float_data');
    expect((int) $total)->toBe((int) DB::table('tb_karute_menu')->where('cd', $venta['menu_cd'][0])->value('kingaku'), $msg);

    // 予約 (category9): franja nueva a +200 días de un empleado con 施術; inválida sin nombre ni teléfono
    $work = recorridoAzar(DB::table('tb_staff_works as w')->join('tb_staff as s', 's.cd', '=', 'w.tb_staff_cd')
        ->join('tb_yoyaku_koumoku_master as m', 'm.cd', '=', 'w.tb_yoyaku_koumoku_master_cd')
        ->where('w.disp_flg', '1')->where('m.type_flg', '1')->where('s.disp_flg', '1'), 'w.cd', ['s.cd as staff', 's.shop_cd', 'm.cd as menu']);
    expect($work)->not->toBeNull($msg);
    $day = now('Asia/Tokyo')->addDays(200);
    App\Models\Reservations\ReservationSlot::create(['tb_staff_cd' => $work->staff, 'moushikomi_date' => $day->format('Y/m/d'), 'start_time' => 9 * 3600,
        'end_time' => 20 * 3600, 'people' => 1, 'start_break_time' => '', 'end_break_time' => '', 'hyouji_flg' => '1', 'disp_flg' => '1']);
    $reserva = ['act' => 'new', 'shop' => (string) $work->shop_cd, 'staff' => (string) $work->staff, 'yoyaku_date' => $day->format('Ymd') . '1000',
        'kijun_time' => '1', 'menu' => [(string) $work->menu => '1'], 'name' => 'ﾀﾅｶ ' . $f->firstName(), 'name_kana' => 'タナカ',
        'tel' => '0612345678', 'mail' => 'yoyaku' . mt_rand() . '@example.com', 'people' => '1', 'comment' => $f->realText(30), 'register_verify' => (string) mt_rand(1, 999999)];
    $this->post(route('admin.reservas.store'), $reserva)->assertOk()->assertSee('popUpWinReloadClose', false);
    expect(DB::table('tb_yoyaku')->where('mail', $reserva['mail'])->value('start_time'))->toBe(36000, $msg);
    // Inválida: el mismo envío otra vez (register_verify) no duplica. Sin nombre ni teléfono SÍ se guarda: el legacy
    // (yoyaku_register.php) no los valida en el servidor, solo el JS del formulario
    $before = DB::table('tb_yoyaku')->count();
    $this->post(route('admin.reservas.store'), $reserva)->assertOk();
    expect(DB::table('tb_yoyaku')->count())->toBe($before, $msg);

    // 予約管理 simple (category3): inválida (sin nombre) y válida
    $category = DB::table('tb_reserve_name')->where('tb_shop_cd', 1)->value('cd');
    $simple = ['act' => 'new', 'mitouroku' => 'mitouroku', 'tb_shop_cd' => '1', 'name' => $f->name(), 'tel' => '090-1111-2222',
        'email' => 'simple' . mt_rand() . '@example.com', 'hiduke' => $day->format('Y/m/d'), 'hour1' => '14', 'min1' => '30', 'ninsuu' => '2',
        'category_cd' => (string) $category, 'staff_cd' => (string) $staff, 'reserve_cd' => ''];
    // Como el legacy, se valida en el 確認 (reserve_new_confirm); el registro final no vuelve a validar
    $this->post(route('admin.reservas.simple.confirm'), ['name' => '', 'email' => 'mal'] + $simple)->assertOk()
        ->assertSee('※必須入力項目です。')->assertSee('※不適切な形式です。');
    $this->post(route('admin.reservas.simple.confirm'), $simple)->assertOk()->assertDontSee('class="Ng"', false);
    $this->post(route('admin.reservas.simple.store'), $simple)->assertOk();
    expect(DB::table('tb_reserve')->where('user_mail', $simple['email'])->value('reserve_people'))->toBe('2', $msg);
});

it('r/ y reserve/ con los datos aleatorios: mismo contrato JSON, alta válida e inválida y socio por token', function () {
    $seed = recorridoSembrar(40, 40);
    $msg = "semilla {$seed}";
    recorridoCamposReserva();

    $work = DB::table('tb_staff_works as w')->join('tb_staff as s', 's.cd', '=', 'w.tb_staff_cd')
        ->join('tb_yoyaku_koumoku_master as m', 'm.cd', '=', 'w.tb_yoyaku_koumoku_master_cd')
        ->where('w.disp_flg', '1')->where('m.type_flg', '1')->where('s.disp_flg', '1')->where('s.reserve_flg', '1')
        ->whereRaw('m.tb_shop_cd IN (s.shop_cd, -1)') // como getStaffMenu de r/
        ->orderBy('s.cd')->orderBy('m.cd')->get(['s.cd as staff', 's.shop_cd', 'm.cd as menu'])->all();
    expect($work)->not->toBe([], $msg);
    $work = $work[mt_rand(0, count($work) - 1)]; // con la semilla, no con random() de PostgreSQL: CRM_SEED repite el caso
    // Día fuera del rango que siembra el seeder (-90 a +60): sin franjas ni reservas previas que ocupen el aforo de la tienda
    // o del empleado (r/ cuenta también las reservas de franjas borradas, como el legacy)
    $day = now('Asia/Tokyo')->startOfDay()->addDays(75);
    App\Models\Reservations\ReservationSlot::create(['tb_staff_cd' => $work->staff, 'moushikomi_date' => $day->format('Y/m/d'), 'start_time' => 9 * 3600,
        'end_time' => 20 * 3600, 'people' => 1, 'start_break_time' => '', 'end_break_time' => '', 'hyouji_flg' => '1', 'disp_flg' => '1']);

    foreach (['r', 'reserve'] as $dir) {
        $sess = Illuminate\Support\Str::random(40);
        $post = fn (string $page, array $data) => $this->withCookie(config('session.cookie'), $sess)->post("/{$dir}/{$page}", $data + ['sess' => $sess]);
        $this->withCookie(config('session.cookie'), $sess)->get("/{$dir}/index.php?shop_cd={$work->shop_cd}")->assertOk();

        $choice = json_decode($post('ajax_getChoiceData.php', ['shop_cd' => (string) $work->shop_cd, 'start_date' => $day->format('Y-m-d'), 'end_date' => $day->format('Y-m-d')])->getContent(), true);
        expect($choice['status'] ?? null)->toBe('ok', $msg . ' ' . json_encode([$work, $choice], JSON_UNESCAPED_UNICODE))
            ->and(array_keys($choice['data']))->toBe(['staff', 'menu', 'settings'])
            ->and(collect($choice['data']['staff'])->pluck('cd')->all())->toContain((string) $work->staff);

        $schedule = json_decode($post('ajax_getScheduleData.php', ['shop_cd' => (string) $work->shop_cd, 'staff_cd' => (string) $work->staff,
            'start_date' => $day->format('Y-m-d'), 'end_date' => $day->format('Y-m-d'), 'menu_cd' => [(string) $work->menu]])->getContent(), true);
        expect($schedule['status'] ?? null)->toBe('ok', $msg)->and(array_keys($schedule['data']))->toBe(['schedule', 'requiredTime', 'untilReserveDate']);
        $free = collect($schedule['data']['schedule'][$day->format('Y-m-d')]['timetable'] ?? [])->filter(fn ($t) => ($t['available'] ?? false) === true)->keys()->all();
        // Contexto del caso en el mensaje: si falla con otra semilla, se ve sin repetirla
        $ctx = $msg . ' ' . json_encode(['dir' => $dir, 'work' => $work, 'config' => DB::table('tb_yoyaku_config')->where('tb_shop_cd', $work->shop_cd)->first(),
            'admin' => DB::table('admin_master')->where('cd', 1)->first(['yoyaku_time_interval', 'yoyaku_setsubi_flg', 'shop_category_flg']),
            'menu' => DB::table('tb_yoyaku_koumoku_master')->where('cd', $work->menu)->first(['shoyou_time', 'tb_setsubi_cd', 'tb_shop_cd', 'hyouji_flg']),
            'day' => $schedule['data']['schedule'][$day->format('Y-m-d')] ?? null, 'requiredTime' => $schedule['data']['requiredTime'] ?? null], JSON_UNESCAPED_UNICODE);
        expect($free)->not->toBe([], $ctx);

        $mail = $dir . mt_rand() . '@example.com';
        $form = ['shop_cd' => (string) $work->shop_cd, 'staff_cd' => (string) $work->staff, 'menu_cd' => [(string) $work->menu],
            'selectedDate' => $day->format('Y-m-d'), 'selectedTime' => $free[array_rand($free)], 'name' => fake('ja_JP')->name(),
            'name_kana' => 'ﾀﾅｶ ﾊﾅｺ', 'tel' => '0612345678', 'mail' => $mail, 'customer_cd' => '', 'token' => ''];
        expect(str_contains((string) $post('ajax_reserveRegister.php', ['name' => '', 'mail' => 'mal@'] + $form)->getContent(), '"status" : "error"'))->toBeTrue($ctx);
        expect($post('ajax_reserveRegister.php', $form)->getContent())->toBe('{ "status" : "ok", "refreshSchedule" : true }', $ctx . ' ' . json_encode($form, JSON_UNESCAPED_UNICODE));
        expect(DB::table('tb_yoyaku')->where('mail', $mail)->value('entry_type'))->toBe('100', $ctx);
    }

    // Socio por token (md5 de cd:touroku_date, Customer::TOKEN_EXPRESSION): r/ le saluda por su nombre
    $member = recorridoAzar(DB::table('tb_customer')->where('email1', 'like', 'rnd%')->where('disp_flg', '1')->where('touroku_kubun', '2'), 'cd');
    // Con 店舗グループ (機能設定 aleatorio de S1) r/ exige shop_cd, como el legacy
    $page = $this->get('/r/index.php?shop_cd=' . $member->tb_shop_cd . '&token=' . md5($member->cd . ':' . $member->touroku_date))->assertOk()->getContent();
    expect(str_contains($page, e($member->name) . '　様'))->toBeTrue($msg . ' socio ' . json_encode(['cd' => $member->cd, 'name' => $member->name,
        'shop' => $member->tb_shop_cd, 'touroku_date' => $member->touroku_date], JSON_UNESCAPED_UNICODE) . ' saludo: ' . mb_substr(strip_tags((string) strstr($page, '様', true)), -120));
    $this->get('/r/check.php?shop_cd=' . $work->shop_cd)->assertOk();
});

it('CSVインポート con filas aleatorias válidas e inválidas', function () {
    $seed = recorridoSembrar(20, 10);
    loginAs('master', 'secreto1');
    session(['nucleo.support_login' => true]);
    $f = fake('ja_JP');
    $header = 'kanri_id,name,name_kana,kojin_birth,kojin_sex,kojin_bloodtype,tel,kojin_mobile,email1,email2,zip,pref,add,add_number,add_build,mailmaga_flg,staff_id';

    $rows = $valid = [];
    $total = mt_rand(5, 15);
    for ($i = 1; $i <= $total; $i++) {
        $ok = mt_rand(1, 100) <= 70;
        $kanri = "IMP-{$seed}-{$i}";
        $rows[] = implode(',', [$kanri, $ok ? $f->name() : '', $f->randomElement(['ﾔﾏﾀﾞ ﾀﾛｳ', 'ヤマダ タロウ', '']),
            $f->randomElement(['1980/2/3', '１９９６/２/２９', '/10/13', '']), $f->randomElement(['男', '女性', '']), $f->randomElement(['A', 'ab', 'X', '']),
            '０９０１２３４５６７８', '', "imp{$i}.{$seed}@example.com", '', '5300001', '大阪府', '大阪市北区', '1-2-3', '', $f->randomElement(['1', '0', '']), '']);
        if ($ok) {
            $valid[] = $kanri;
        }
    }
    $csv = $header . "\r\n" . 'títulos' . "\r\n" . implode(',', array_fill(0, 17, '文字列')) . "\r\n" . '↑は編集しないでください。' . "\r\n"
        . implode("\r\n", $rows) . "\r\n";
    $file = Illuminate\Http\UploadedFile::fake()->createWithContent('customer.csv', mb_convert_encoding($csv, 'SJIS-win', 'UTF-8'));

    $this->post(route('admin.clientes.import.store'), ['csvFile' => $file, 'act' => 'import'])->assertRedirect(route('admin.clientes.import'));
    $page = $this->get(route('admin.clientes.import'))->assertOk();
    expect(DB::table('tb_customer')->where('kanri_id', 'like', "IMP-{$seed}-%")->pluck('kanri_id')->sort()->values()->all())
        ->toBe(collect($valid)->sort()->values()->all(), "semilla {$seed}");
    if ($valid) {
        $page->assertSee(count($valid) . '件 追加しました。');
    }
    if (count($valid) < $total) {
        $page->assertSee('名前を入力してください。');
    }
    // La kana de medio ancho se guarda en ancho completo (como el legacy)
    expect(DB::table('tb_customer')->where('kanri_id', 'like', "IMP-{$seed}-%")->where('name_kana', 'like', '%ﾀ%')->exists())->toBeFalse();
});

it('日報 y スタッフ別集計 cuadran con la fórmula del legacy (ajax_report.php y ajax_staffTotal.php) sobre las ventas aleatorias', function () {
    $seed = recorridoSembrar(60, 10);
    loginAs('master', 'secreto1');
    $msg = "semilla {$seed}";

    // Fórmula del legacy recalculada en PHP sobre las filas: por cuenta (cliente + category_inner_group) con fila スタッフ (-1)
    // vigente y empleado existente; 売上 = Σ メニュー (-2), その他割引 = Σ -4, 歩合 = Σ rank de -1 (una vez por fila -5)
    $shop = recorridoAzar(DB::table('tb_customer_sub')->where('tb_search_form_cd', -1), 'cd', ['int_data'])?->int_data;
    $from = now('Asia/Tokyo')->subYear()->format('Y/m/d');
    $to = now('Asia/Tokyo')->format('Y/m/d');
    $rows = DB::table('tb_customer_sub')->where('tb_search_cate_cd', -1)->where('disp_flg', '1')->get()
        ->groupBy(fn ($r) => $r->tb_customer_cd . '|' . $r->category_inner_group);
    $staffCds = DB::table('tb_staff')->pluck('cd')->map(fn ($cd) => (string) $cd)->flip();
    $expected = ['menu' => 0.0, 'other' => 0.0, 'buai' => 0.0];
    $byStaff = [];
    foreach ($rows as $group) {
        $staffRow = $group->firstWhere('tb_search_form_cd', -1);
        if (! $staffRow || ! isset($staffCds[(string) $staffRow->array_data])) {
            continue;
        }
        $byStaff[(string) $staffRow->array_data] = ($byStaff[(string) $staffRow->array_data] ?? 0) + $group->where('tb_search_form_cd', -5)->sum('float_data');
        if ($staffRow->update_date < $from || $staffRow->update_date > $to) {
            continue;
        }
        $menu = $group->where('tb_search_form_cd', -2)->sum('float_data');
        if ((int) $staffRow->int_data === (int) $shop) {
            $expected['menu'] += $menu;
            $expected['other'] += $group->where('tb_search_form_cd', -4)->sum('float_data');
            $expected['buai'] += $group->where('tb_search_form_cd', -5)->count() * (float) $staffRow->rank;
        }
    }
    $keihi = (float) DB::table('tb_customer_sub')->where('tb_search_form_cd', -10)->where('disp_flg', '1')->where('int_data', $shop)
        ->whereBetween('update_date', [$from, $to])->sum('float_data');

    $html = $this->post(route('legacy.ventas.report'), ['shop_cd' => $shop, 'date1' => $from, 'date2' => $to])->assertOk()->getContent();
    expect(str_contains($html, number_format($expected['menu']) . '円'))->toBeTrue("{$msg}: 売上 " . number_format($expected['menu']))
        ->and(str_contains($html, number_format($expected['menu'] - $expected['other'] - $keihi) . '円'))->toBeTrue("{$msg}: 純利益")
        ->and(str_contains($html, number_format($expected['menu'] - $expected['other'] - $keihi - $expected['buai']) . '円'))->toBeTrue("{$msg}: 粗利益");

    // スタッフ別集計 de un empleado con ventas: el total del periodo es la suma de sus filas 合計
    $staffCd = array_rand($byStaff);
    $html = $this->post(route('legacy.ventas.staff-total'), ['staff_cd' => $staffCd, 'date1' => '2000/01/01', 'date2' => $to])->assertOk()->getContent();
    expect(str_contains($html, number_format($byStaff[$staffCd])))->toBeTrue("{$msg}: スタッフ {$staffCd} " . number_format($byStaff[$staffCd]));
});

it('CSV de clientes en SJIS con las columnas de tb_koumoku: textos de 255, kana de medio ancho y caracteres fuera de SJIS', function () {
    $seed = recorridoSembrar(30, 10);
    loginAs('master', 'secreto1');
    DB::table('tb_koumoku')->insert([
        ['cd' => 1, 'tb_name' => 'tb_customer', 'tb_koumoku' => 'id', 'tb_koumoku_name' => '会員番号', 'koumoku_select' => '1'],
        ['cd' => 2, 'tb_name' => 'tb_customer', 'tb_koumoku' => 'name', 'tb_koumoku_name' => '名前', 'koumoku_select' => '1'],
        ['cd' => 3, 'tb_name' => 'tb_customer', 'tb_koumoku' => 'name_kana', 'tb_koumoku_name' => 'フリガナ', 'koumoku_select' => '1'],
        ['cd' => 4, 'tb_name' => 'tb_customer', 'tb_koumoku' => 'add', 'tb_koumoku_name' => '住所', 'koumoku_select' => '1'],
    ]);
    $cases = recorridoSociosPorCaso();

    foreach (['long', 'halfKana', 'rareKanji'] as $case) {
        $row = DB::table('tb_customer')->where('cd', $cases[$case])->first();
        $response = $this->get(route('admin.clientes.export', ['format' => 'standard', 'id' => $row->id]));
        $response->assertOk();
        expect((string) $response->headers->get('content-type'))->toContain('Shift_JIS');
        $raw = $response->streamedContent();
        expect(mb_check_encoding($raw, 'SJIS-win'))->toBeTrue("semilla {$seed}, {$case}");
        $lines = explode("\r\n", mb_convert_encoding($raw, 'UTF-8', 'SJIS-win'));
        expect($lines[0])->toBe('"会員番号","名前","フリガナ","住所"');
        $line = collect($lines)->first(fn ($l) => str_contains($l, "\t" . $row->id . '"'));
        expect($line)->not->toBeNull("semilla {$seed}, {$case}: el socio no sale en el CSV");
        if ($case === 'long') {
            expect(str_contains($line, $row->add))->toBeTrue('dirección de 255 caracteres entera');
        }
        if ($case === 'halfKana') {
            expect(str_contains($line, $row->name_kana))->toBeTrue('kana de medio ancho tal cual');
        }
    }
});

/** Enlaces (url) de un menú lateral de config/menu, recorriendo bloques y sub-bloques; sin los que su `can` oculta */
function recorridoEnlacesMenu(array $node): array
{
    if (isset($node['url'], $node['can']) && ! Gate::forUser(Auth::guard('admin')->user())->allows($node['can'])) {
        return [];
    }
    $urls = [];
    foreach ($node as $key => $value) {
        if ($key === 'url' && is_string($value)) {
            $urls[] = $value;
        } elseif (is_array($value)) {
            $urls = array_merge($urls, recorridoEnlacesMenu($value));
        }
    }

    return $urls;
}

it('menú: cada entrada de 顧客管理, 販売管理 y 予約管理 (también la navegación del 予約表) abre una pantalla que funciona', function () {
    $seed = recorridoSembrar(20, 20);
    loginAs('master', 'secreto1');
    session(['nucleo.support_login' => true]); // también las entradas de mantenimiento (CSVインポート)

    $urls = array_merge(recorridoEnlacesMenu(config('menu.clientes')), recorridoEnlacesMenu(config('menu.ventas')),
        array_filter(recorridoEnlacesMenu(config('menu.promocion')), fn ($u) => str_contains($u, 'category3/reservation')));
    // Navegación de 予約管理 (yoyaku_navi): los enlaces del 予約表 a category9
    preg_match_all('#href="([^"]*category9/yoyaku/[^"\#]+)"#', recorridoSinError('get', '/system/category9/yoyaku/time_table.php'), $m);
    $urls = array_unique(array_merge($urls, array_map(fn ($u) => parse_url(html_entity_decode($u), PHP_URL_PATH), $m[1])));

    expect(count($urls))->toBeGreaterThan(20);
    $failures = [];
    foreach ($urls as $url) {
        $path = str_starts_with($url, 'http') ? parse_url($url, PHP_URL_PATH) : $url;
        $status = $this->get($path)->getStatusCode();
        if ($status >= 500 || $status === 404 || $status === 403) {
            $failures[] = "{$path}: {$status}";
        }
    }
    expect($failures)->toBe([], "semilla {$seed}");
});

it('POST de todas las rutas del grupo con cuerpo vacío y con datos aleatorios: ningún 500 ni error en el log', function () {
    $seed = recorridoSembrar(30, 30);
    loginAs('master', 'secreto1');
    // Como en producción: con APP_DEBUG la página de error de un 400 tarda hasta 30 s en pintarse (solo en pruebas)
    config(['app.debug' => false]);
    $v = recorridoValores();
    $f = fake('ja_JP');
    $errors = [];
    Event::listen(MessageLogged::class, function (MessageLogged $e) use (&$errors) {
        if (in_array($e->level, ['error', 'critical', 'alert', 'emergency'], true)) {
            $errors[] = mb_substr($e->message, 0, 300);
        }
    });

    $prefixes = ['admin.clientes.', 'admin.ventas.', 'admin.reservas.', 'legacy.clientes.', 'legacy.reservas.', 'legacy.ventas.'];
    $routes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RouteItem $r) => array_intersect(['POST', 'PUT', 'DELETE'], $r->methods())
            && collect($prefixes)->contains(fn ($p) => str_starts_with((string) $r->getName(), $p)))
        ->values();
    expect($routes->count())->toBeGreaterThan(100);

    // Datos al azar con los nombres de campo más comunes del grupo
    $random = fn () => ['cd' => $v['customer'], 'kaiin_cd' => $v['customer'], 'customer_cd' => $v['customer'], 'staff_cd' => $v['staff'],
        'shop' => 1, 'shop_cd' => 1, 'tb_shop_cd' => 1, 'date' => $v['date'], 'date1' => $v['date'], 'date2' => $v['date'], 'hiduke' => $v['date'],
        'name' => $f->randomElement([$f->name(), 'ﾔﾏﾀﾞ', str_repeat('長', 300), '<b>x</b>', '😊']), 'tel' => $f->randomElement(['abc', '090-1111-2222', '']),
        'email' => $f->randomElement(['mal', 'a@example.com']), 'act' => $f->randomElement(['new', 'up', 'del', 'x']),
        'value' => $f->randomElement(['-1', '0', '99999999999', 'abc']), 'page' => $f->randomElement(['-1', '0', '9999', 'x']), 'rank' => 'x'];

    $failures = [];
    foreach ($routes as $route) {
        $method = in_array('POST', $route->methods(), true) ? 'post' : (in_array('PUT', $route->methods(), true) ? 'put' : 'delete');
        $uri = recorridoUri($route, $v);
        foreach ([[], $random()] as $data) {
            $errors = [];
            // Savepoint por petición: un error SQL aborta la transacción de la prueba y arrastraría a las siguientes
            DB::beginTransaction();
            $started = microtime(true);
            $response = $this->{$method}($uri, $data);
            if ($response->baseResponse instanceof StreamedResponse) {
                try {
                    $response->streamedContent();
                } catch (Throwable $e) {
                    $failures[] = "{$method} {$uri}: streaming " . $e->getMessage();
                }
            }
            DB::rollBack();
            if (microtime(true) - $started > 10) {
                $failures[] = "{$method} {$uri}: tarda " . round(microtime(true) - $started) . ' s';
            }
            if ($response->getStatusCode() >= 500) {
                $failures[] = "{$method} {$uri} " . ($data ? 'aleatorio' : 'vacío') . ': ' . $response->getStatusCode() . ' '
                    . mb_substr((string) $response->exception?->getMessage(), 0, 200);
            } elseif ($errors) {
                $failures[] = "{$method} {$uri}: log " . implode(' | ', $errors);
            }
        }
    }
    expect($failures)->toBe([], "semilla {$seed}");
});

it('regresión semilla 479887579: el recorrido POST con esa semilla no da 500 (割引額 fuera del rango de integer)', function () {
    // Mismo arranque que el recorrido POST, con la semilla del fallo fijada
    $seed = seedNucleoAleatorio(479887579);
    ClientesAleatorioSeeder::$customers = 30;
    ClientesAleatorioSeeder::$reservations = 30;
    $this->seed(ClientesAleatorioSeeder::class);
    loginAs('master', 'secreto1');
    config(['app.debug' => false]);

    foreach (['admin.ventas.discounts.store' => 'value', 'admin.ventas.menus.store' => 'kingaku'] as $route => $field) {
        foreach (['99999999999', '-99999999999', '1e20'] as $value) {
            $status = $this->post(route($route), ['name' => 'x', $field => $value, 'tb_shop_cd' => 1, 'shop' => 1])->getStatusCode();
            expect($status)->toBeLessThan(500, "semilla {$seed} {$route} {$value}");
        }
    }
});

it('regresión semilla 100303551: el personal solo tiene franjas y 施術 de su propia tienda (las tiendas sin personal no reciben al master)', function () {
    $seed = seedNucleoAleatorio(100303551);
    ClientesAleatorioSeeder::$customers = 40;
    ClientesAleatorioSeeder::$reservations = 40;
    $this->seed(ClientesAleatorioSeeder::class);

    $ajenos = DB::table('tb_staff_works as w')->join('tb_staff as s', 's.cd', '=', 'w.tb_staff_cd')
        ->join('tb_yoyaku_koumoku_master as m', 'm.cd', '=', 'w.tb_yoyaku_koumoku_master_cd')
        ->whereRaw('m.tb_shop_cd NOT IN (s.shop_cd, -1)')->count();
    expect($ajenos)->toBe(0, "semilla {$seed}");
});

it('siembra con el volumen por defecto encima de DemoSeeder (lotes troceados por parámetros, como en :8081)', function () {
    $seed = seedNucleoAleatorio();
    $this->seed(Database\Seeders\Demo\ClientesDemoSeeder::class);
    ClientesAleatorioSeeder::$customers = 400;
    ClientesAleatorioSeeder::$reservations = 300;
    $before = DB::table('tb_customer_sub')->count();

    $this->seed(ClientesAleatorioSeeder::class);

    expect(DB::table('tb_customer')->where('email1', 'like', 'rnd%@example.com')->count())->toBe(400, "semilla {$seed}")
        // Ventas y 追加情報 juntas en tb_customer_sub: más filas que 65.535 / columnas en un solo lote
        ->and(DB::table('tb_customer_sub')->count() - $before)->toBeGreaterThan(4000);
});
