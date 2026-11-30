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

/** Valores reales de los parámetros de ruta y de la consulta, sacados de los datos sembrados */
function recorridoValores(): array
{
    $customer = DB::table('tb_customer')->where('email1', 'like', 'rnd%')->where('disp_flg', '1')
        ->whereExists(fn ($q) => $q->from('tb_raiten_rireki')->whereColumn('user_cd', 'tb_customer.cd'))->inRandomOrder()->value('cd')
        ?? DB::table('tb_customer')->value('cd');
    $slot = DB::table('tb_yoyaku as y')->join('tb_yoyaku_uketsuke_day as d', 'd.cd', '=', 'y.tb_yoyaku_uketsuke_day_cd')
        ->where('y.disp_flg', '1')->inRandomOrder()->first(['y.cd', 'd.moushikomi_date', 'd.tb_staff_cd']);

    return [
        'customer' => $customer,
        'karte' => DB::table('tb_karute')->where('tb_customer_cd', $customer)->value('cd') ?? DB::table('tb_karute')->value('cd') ?? 1,
        'photo' => DB::table('tb_photo_album')->where('tb_customer_cd', $customer)->value('cd') ?? DB::table('tb_photo_album')->value('cd') ?? 1,
        'category' => DB::table('tb_search_cate')->where('category', 'category1')->value('cd') ?? 1,
        'field' => DB::table('tb_search_form')->where('category', 'category1')->value('cd') ?? 1,
        'type' => 'kingaku',
        'rank' => DB::table('tb_kingaku_rank_master')->value('cd') ?? 1,
        'product' => DB::table('sales_items')->inRandomOrder()->value('cd') ?? 1,
        'reservation' => DB::table('tb_reserve')->inRandomOrder()->value('cd') ?? 1,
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
        ->and($customers->contains(fn ($c) => $c->paid_member_flg == 2))->toBeTrue();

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
