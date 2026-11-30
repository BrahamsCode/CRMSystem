<?php

use App\Models\Staff;
use App\Services\Nucleo\Kengen;
use Database\Seeders\Aleatorio\NucleoAleatorioSeeder;
use Database\Seeders\AleatorioSeeder;
use Database\Seeders\Demo\NucleoDemoSeeder;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../Recorrido/helpers.php';

// Datos aleatorios (fase de pruebas aleatorias, Tarea A): el llamador y los datos del núcleo

/** CRM_SEED solo durante la prueba (también si ya viene del entorno, p. ej. al repetir una semilla) */
function withCrmSeed(?string $value): void
{
    foreach ([&$_ENV, &$_SERVER] as &$vars) {
        if ($value === null) {
            unset($vars['CRM_SEED']);
        } else {
            $vars['CRM_SEED'] = $value;
        }
    }
    putenv($value === null ? 'CRM_SEED' : "CRM_SEED={$value}");
}

beforeEach(function () {
    AleatorioSeeder::$seed = null;
    $this->outerSeed = getenv('CRM_SEED') ?: null;
});
afterEach(function () {
    AleatorioSeeder::$seed = null;
    withCrmSeed($this->outerSeed);
});

/** Filas añadidas por NucleoAleatorioSeeder en una ejecución */
function nucleoAleatorioRun(): array
{
    return [
        'staff' => DB::table('tb_staff')->where('login_id', 'like', 'r%')->orderBy('login_id')->pluck('name')->all(),
        'areas' => DB::table('tb_area')->orderBy('cd')->pluck('name')->all(),
    ];
}

it('AleatorioSeeder imprime la semilla, respeta CRM_SEED y salta los módulos que aún no existen', function () {
    seedLegacyBase();
    $this->seed(NucleoDemoSeeder::class);
    withCrmSeed('4242');

    $this->artisan('db:seed', ['--class' => AleatorioSeeder::class])
        ->expectsOutputToContain('semilla 4242')
        ->assertSuccessful();

    expect(AleatorioSeeder::$seed)->toBe(4242)
        ->and(DB::table('tb_staff')->where('login_id', 'like', 'r%')->count())->toBe(NucleoAleatorioSeeder::STAFF)
        ->and(config('app.faker_locale'))->toBe('ja_JP');
});

it('se niega a correr en producción', function () {
    app()->detectEnvironment(fn () => 'production');

    expect(fn () => AleatorioSeeder::ensureSeed())->toThrow(RuntimeException::class);
    expect(fn () => (new AleatorioSeeder)->run())->toThrow(RuntimeException::class);
});

it('se puede repetir: con la misma semilla añade los mismos datos con cd y login_id nuevos, sin choques', function () {
    $seed = seedNucleoAleatorio(777);
    $first = nucleoAleatorioRun();
    $counts = fn () => collect(['tb_shop', 'tb_staff', 'tb_staff_group', 'tb_kengen', 'tb_area'])
        ->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])->all();
    $before = $counts();

    AleatorioSeeder::useSeed($seed);
    $this->seed(NucleoAleatorioSeeder::class);
    $second = nucleoAleatorioRun();

    // Mismos nombres (Faker con la semilla) y el doble de staff r*
    expect(count($second['staff']))->toBe(2 * NucleoAleatorioSeeder::STAFF)
        ->and(array_count_values($second['staff']))->each->toBe(2);

    // Sin cd ni login_id repetidos
    foreach (['tb_shop', 'tb_staff', 'tb_staff_group', 'tb_kengen', 'tb_area'] as $table) {
        expect(DB::table($table)->count())->toBe(DB::table($table)->distinct()->count('cd'), $table);
    }
    expect(DB::table('tb_staff')->count())->toBe(DB::table('tb_staff')->distinct()->count('login_id'))
        ->and(DB::table('tb_shop')->where('disp_flg', '1')->count())
        ->toBe(DB::table('tb_shop')->where('disp_flg', '1')->distinct()->count('kaishamei'))
        ->and($counts()['tb_staff'])->toBe($before['tb_staff'] + NucleoAleatorioSeeder::STAFF)
        ->and($counts()['tb_area'])->toBeGreaterThan($before['tb_area']);
    expect($first['areas'])->not->toBeEmpty();
});

it('siembra la variedad pedida: tiendas de baja y sin opcionales, grupos con permisos distintos y uno desactivado', function () {
    $seed = seedNucleoAleatorio();
    $msg = "semilla {$seed}";

    // Tiendas: una completa con un campo de 255, una mínima sin área ni grupo
    $new = DB::table('tb_shop')->where('cd', '>', 7)->orderBy('cd')->get();
    expect($new->count())->toBeGreaterThanOrEqual(2, $msg)
        ->and(mb_strlen($new[0]->add_build))->toBe(255, $msg)
        ->and($new[1]->area_cd)->toBeNull($msg)
        ->and($new[1]->shop_category_cd)->toBeNull($msg);

    // Grupos: 4 nuevos, el desactivado con disp_flg 9 y staff activo dentro
    $groups = DB::table('tb_staff_group')->where('cd', '>', 3)->orderBy('cd')->get()->keyBy(fn ($g) => preg_replace('/\d+$/', '', $g->name));
    expect($groups->keys()->all())->toBe([NucleoAleatorioSeeder::GROUP_RANDOM, NucleoAleatorioSeeder::GROUP_VIEW_ONLY, NucleoAleatorioSeeder::GROUP_NO_DELETE, NucleoAleatorioSeeder::GROUP_DISABLED])
        ->and($groups[NucleoAleatorioSeeder::GROUP_DISABLED]->disp_flg)->toBe('9');

    $kengen = app(Kengen::class);
    $staffIn = fn (string $group) => Staff::query()->where('tb_staff_group_cd', $groups[$group]->cd)->where('disp_flg', '1')->firstOrFail();
    $viewOnly = $staffIn(NucleoAleatorioSeeder::GROUP_VIEW_ONLY);
    $noDelete = $staffIn(NucleoAleatorioSeeder::GROUP_NO_DELETE);
    $disabled = $staffIn(NucleoAleatorioSeeder::GROUP_DISABLED);
    expect($kengen->allows($viewOnly, 1001, 1))->toBeTrue()
        ->and($kengen->allows($viewOnly, 1001, 2))->toBeFalse()
        ->and($kengen->allows($noDelete, 1001, 3))->toBeTrue()
        ->and($kengen->allows($noDelete, 1001, 4))->toBeFalse()
        // Paridad con cKengen (revisión cruzada #3, decide Japón): grupo desactivado = matriz vacía = todo
        ->and($kengen->allows($disabled, 1001, 4))->toBeTrue();

    // Staff: login r<n> con la clave de demo, en tiendas activas
    $staff = DB::table('tb_staff')->where('login_id', 'like', 'r%')->get();
    $activeShops = DB::table('tb_shop')->where('disp_flg', '1')->pluck('cd')->map(fn ($cd) => (int) $cd)->all();
    expect($staff)->toHaveCount(NucleoAleatorioSeeder::STAFF)
        ->and($staff->every(fn ($s) => in_array((int) $s->shop_cd, $activeShops, true)))->toBeTrue($msg)
        ->and($staff->pluck('login_pass')->unique()->all())->toBe([NucleoDemoSeeder::DEMO_PASSWORD]);

    // エリア: una rama nueva con una hija borrada
    expect(DB::table('tb_area')->where('disp_flg', '9')->count())->toBeGreaterThanOrEqual(1, $msg);

    // ショートカット: sembradas con el 初期化 y algunas en la cabecera, con orden 1..n
    $ranks = DB::table('tb_bookmark')->where('bookmark_flg', '1')->orderBy('user_rank')->pluck('user_rank')->unique()->values()->all();
    expect(DB::table('tb_bookmark')->count())->toBe(63)
        ->and($ranks)->toBe($ranks ? range(1, count($ranks)) : []);

    // 機能設定: guardado por la pantalla (ciclo de フォローメール con min ≤ max)
    [$lo, $hi] = explode('<>', (string) DB::table('admin_master')->where('cd', 1)->value('shuki_limit'));
    expect((int) $lo)->toBeLessThanOrEqual((int) $hi, $msg)
        ->and(DB::table('admin_master')->where('cd', 1)->value('smtp_domain'))->toBeNull();

    // Teléfonos sin guiones ni separadores, como los guarda el legacy (replace_tel en los 確認); el CTI busca el número exacto
    $phones = DB::table('tb_shop')->select('tel', 'fax', 'mycolle_tel')->get()->flatMap(fn ($r) => (array) $r)
        ->merge(DB::table('tb_staff')->select('tel', 'fax', 'mtel1', 'mtel2')->get()->flatMap(fn ($r) => (array) $r));
    expect($phones->filter(fn ($t) => preg_match('#[-ー*/]#u', (string) $t))->values()->all())->toBe([], $msg);
});
