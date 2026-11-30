<?php

use App\Mail\Base\ContactMail;
use App\Models\Staff;
use Database\Seeders\Aleatorio\NucleoAleatorioSeeder;
use Database\Seeders\Demo\NucleoDemoSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

require_once __DIR__.'/helpers.php';
require_once __DIR__.'/../Nucleo/helpers.php';

/*
 * Recorrido del núcleo con datos aleatorios (fase de pruebas aleatorias, Tarea B). Base: backup mínimo + DemoSeeder del
 * núcleo + NucleoAleatorioSeeder con una semilla al azar (CRM_SEED la repite; sale en cada fallo).
 * - Todas las rutas GET del núcleo (category0, portadas de módulo, お問い合わせ, 郵便番号, gráficos, subidas, システム選択)
 *   como master, 店長, staff limitado (QA部分権限), staff de 閲覧のみ y staff de un grupo desactivado: sin 500 y con 403
 *   donde el legacy no deja entrar (category0 solo master; mantenimiento solo desarrollo o soporte).
 * - Menú global, cabecera, portada y ショートカット: cada enlace que ve cada tipo de staff lleva a una pantalla (ni 403,
 *   ni 404, ni 500).
 * - Login, cambio de tienda (en el legacy la tienda sale del staff al entrar: se sale y se entra con otro) y logout.
 * - Los POST principales de 基本情報管理 con datos aleatorios válidos e inválidos.
 * Ninguna excepción reportada (Exceptions::fake) y nada hacia fuera (Http::fake, Mail::fake).
 */

beforeEach(function () {
    Exceptions::fake();
    Http::fake();
    Mail::fake();
    config(['crm.stage' => '', 'crm.developer_ips' => []]);
    $this->seedUsed = seedNucleoAleatorio();
});

afterEach(function () {
    Exceptions::assertNothingReported();
});

/** Tipos de staff: [login_id, clave] (los de grupos aleatorios se buscan por el prefijo del grupo) */
function recorridoStaff(): array
{
    $inGroup = fn (string $prefix) => DB::table('tb_staff')->join('tb_staff_group as g', 'g.cd', '=', 'tb_staff.tb_staff_group_cd')
        ->where('g.name', 'like', $prefix.'%')->where('tb_staff.disp_flg', '1')->orderBy('tb_staff.cd')->value('tb_staff.login_id');

    return [
        'master' => ['master', 'secreto1'],
        '店長' => ['tencho_umeda', NucleoDemoSeeder::DEMO_PASSWORD],
        '部分権限' => ['qa_partial', NucleoDemoSeeder::LIMITED_PASSWORD],
        '閲覧のみ' => [$inGroup(NucleoAleatorioSeeder::GROUP_VIEW_ONLY), NucleoDemoSeeder::DEMO_PASSWORD],
        '無効グループ' => [$inGroup(NucleoAleatorioSeeder::GROUP_DISABLED), NucleoDemoSeeder::DEMO_PASSWORD],
    ];
}

/**
 * Rutas GET del núcleo con su acceso: common (todo staff), master (category0), maint (nucleo.maintenance), create
 * (nucleo.shop-create). Los parámetros salen de los datos sembrados.
 *
 * @return list<array{0: string, 1: string, 2: int}> [url, acceso, estado esperado si entra]
 */
function recorridoRoutes(): array
{
    $shop = (int) DB::table('tb_shop')->where('cd', '>', 7)->where('disp_flg', '1')->orderByDesc('cd')->value('cd');
    $deleted = (int) DB::table('tb_shop')->where('disp_flg', '9')->value('cd');
    $area = (int) DB::table('tb_area')->where('disp_flg', '1')->whereNotNull('pid')->orderByDesc('cd')->value('cd');
    $areaPid = (int) DB::table('tb_area')->where('cd', $area)->value('pid');
    $group = (int) DB::table('tb_staff_group')->where('disp_flg', '1')->orderByDesc('cd')->value('cd');
    $category = (int) DB::table('tb_shop_category')->where('flg', 1)->value('cd');

    return [
        // Portada, portadas de módulo y comunes
        ['/system/select.php', 'common', 200],
        ['/system/config.php', 'common', 302], // asistente ya hecho → システム選択
        ...collect([1, 3, 5, 6, 7])->flatMap(fn ($n) => [["/system/category{$n}", 'common', 200], ["/system/category{$n}/index.php", 'common', 200]])->all(),
        ['/system/category9', 'common', 302], // 予約管理: va directo a la タイムテーブル, como el legacy
        ['/system/category9/index.php', 'common', 302],
        ['/system/contact', 'common', 200],
        ['/system/contact/index.php', 'common', 200],
        ...collect(['system/inc', 'system/category0/config', 'system/category0/shop', 'system/category1/customer', 'system/category5/staff'])
            ->map(fn ($p) => ["/{$p}/zip.php?zip=".fake()->numerify('#######'), 'common', 200])->all(),
        ['/system/inc/graph_bar.php?v='.urlencode('A<>'.mt_rand(0, 99).'<>B<>'.mt_rand(0, 99)), 'common', 200],
        ['/system/inc/graph_pie.php?v='.urlencode('A<>'.mt_rand(0, 99).'<>B<>0'), 'common', 200],
        ['/system/inc/graph_pie.php', 'common', 200], // sin datos
        ['/system/uploads/no-existe-'.mt_rand().'.jpg', 'common', 404],
        ['/hp/uploads/no-existe-'.mt_rand().'.jpg', 'common', 404],

        // 基本情報管理: solo master
        ['/system/category0', 'master', 200],
        ['/system/category0/index.php', 'master', 200],
        ['/system/category0/config/config.php', 'master', 200],
        ['/system/category0/config/features_config.php', 'master', 200],
        ['/system/category0/config/authority.php', 'master', 200],
        ["/system/category0/config/ajax_group_authority.php?gcd={$group}", 'master', 200],
        ['/system/category0/config/bookmark.php', 'master', 200],
        ['/system/category0/config/bookmark_list.php', 'master', 200],
        ['/system/category0/config/area.php', 'master', 200],
        ["/system/category0/config/area.php?pid={$areaPid}", 'master', 200],
        ["/system/category0/config/area_edit.php?upflg=update&area_cd={$area}&pid={$areaPid}", 'master', 200],
        ["/system/category0/config/area_edit.php?upflg=new&pid={$areaPid}", 'master', 200],
        ["/system/category0/config/area_confirm.php?del_cd={$area}&pid={$areaPid}", 'master', 200],
        ['/system/category0/shop/shop_list.php', 'master', 200],
        ['/system/category0/shop/shop_list.php?disp_flg=all&kensu=50', 'master', 200],
        ['/system/category0/shop/shop_list.php?disp_flg=9&kaishamei='.urlencode(mb_substr(fake()->city(), 0, 2)), 'master', 200],
        ['/system/category0/shop/shop_list.php?kensu=1&page='.mt_rand(1, 20), 'master', 200],
        ["/system/category0/shop/shop_list.php?shop_category_cd={$category}", 'master', 200],
        ["/system/category0/shop/shop_detail.php?shop_cd={$shop}", 'master', 200],
        ["/system/category0/shop/shop_detail.php?shop_cd={$deleted}", 'master', 200],
        ["/system/category0/shop/shop_new.php?shop_cd={$shop}", 'master', 200],
        ["/system/category0/shop/shop_new_complete.php?shop_cd={$shop}", 'master', 200],
        ['/system/category0/shop/shop_category.php', 'master', 200],
        ["/system/category0/shop/shop_category.php?cd={$category}", 'master', 200],

        // Mantenimiento y alta de tienda: con STAGE=docker, IP de desarrollo o login de soporte
        ['/system/category0/config/authority_contents_list.php', 'maint', 200],
        ['/system/category0/config/authority_contents.php?cd=1001', 'maint', 200],
        ['/system/category0/config/system.php', 'maint', 200],
        ['/system/category0/config/slim_list.php', 'maint', 200],
        ['/system/category0/shop/shop_new.php', 'create', 200],
    ];
}

it('recorre todas las rutas GET del núcleo con cada tipo de staff: sin 500 y 403 donde el legacy no deja entrar', function () {
    $seed = $this->seedUsed;
    $routes = recorridoRoutes();

    foreach (recorridoStaff() as $type => [$loginId, $pass]) {
        expect($loginId)->not->toBeNull("{$type} (semilla {$seed})");
        loginAs($loginId, $pass)->assertRedirect('/system/select.php');

        foreach ($routes as [$url, $access, $status]) {
            $expected = match ($access) {
                'common' => $status,
                'master' => $type === 'master' ? $status : 403,
                default => 403, // sin STAGE=docker ni soporte, ni siquiera master
            };
            $code = $this->get($url)->getStatusCode();
            expect($code)->toBe($expected, "{$type} GET {$url} (semilla {$seed})");
        }
        $this->post('/system/logout.php');
        $this->get('/system/logout.php');
    }

    // Con STAGE=docker (Common::isDevelopmentAuthorityFromIP), master entra también en mantenimiento y en el alta
    config(['crm.stage' => 'docker']);
    loginAs('master', 'secreto1');
    foreach ($routes as [$url, $access, $status]) {
        expect($this->get($url)->getStatusCode())->toBe($status, "master+docker GET {$url} (semilla {$seed})");
    }
    // Vuelta del popup de ac.crm-s.jp sin Referer: no 500
    foreach (['slim_href.php', 'slim_del_href.php'] as $page) {
        expect($this->get("/system/category0/config/{$page}")->getStatusCode())->toBeLessThan(500, "{$page} (semilla {$seed})");
    }
});

/** Enlaces internos de una página (href a /system/ o relativos resueltos), sin logout ni anclas */
function recorridoLinks(string $html, string $base): array
{
    preg_match_all('/<a\s[^>]*href=["\']([^"\'#]+)["\']/i', $html, $m);

    return collect($m[1])->map(fn ($href) => html_entity_decode(trim($href)))
        ->filter(fn ($href) => $href !== '' && ! preg_match('/^(javascript:|mailto:|tel:|https?:)/i', $href))
        ->map(fn ($href) => str_starts_with($href, '/') ? $href : rtrim(dirname($base.'x'), '/').'/'.$href)
        ->filter(fn ($href) => str_starts_with($href, '/system/') && ! str_contains($href, 'logout'))
        ->unique()->values()->all();
}

it('menú global, cabecera, portada y ショートカット: cada enlace que ve cada tipo de staff lleva a una pantalla', function () {
    $seed = $this->seedUsed;
    // Algunos atajos en la cabecera con seguridad (el seeder los marca al azar)
    DB::table('tb_bookmark')->whereIn('cd', DB::table('tb_bookmark')->orderBy('cd')->limit(10)->pluck('cd'))->update(['bookmark_flg' => '1']);
    $problems = [];

    foreach (recorridoStaff() as $type => [$loginId, $pass]) {
        loginAs($loginId, $pass);
        $select = $this->get('/system/select.php');
        $select->assertOk();
        $pages = ['/system/select.php' => $select->getContent()];

        // Cada pestaña de módulo de la portada, y su página (cabecera + menú lateral + atajos)
        foreach (recorridoLinks($select->getContent(), '/system/') as $tab) {
            if (preg_match('#^/system/category\d+/?(index\.php)?$#', $tab)) {
                // 予約管理 redirige a su タイムテーブル: se juzga la página final (followingRedirects vale para una petición)
                $response = $this->followingRedirects()->get($tab);
                expect($response->getStatusCode())->toBe(200, "{$type} {$tab} → ".$response->headers->get('Location')." (semilla {$seed})");
                $pages[$tab] = $response->getContent();
            }
        }

        $links = collect($pages)->flatMap(fn ($html, $url) => recorridoLinks($html, $url))->unique()->values();
        foreach ($links as $link) {
            $code = $this->followingRedirects()->get($link)->getStatusCode();
            if (in_array($code, [403, 404], true) || $code >= 500) {
                $problems[] = "{$type}: {$code} {$link}";
            }
        }
        expect($links->count())->toBeGreaterThan(5, "{$type} (semilla {$seed})");
        $this->get('/system/logout.php');
    }

    expect($problems)->toBe([], "semilla {$seed}");
});

it('login, cambio de tienda y logout con cada tipo de staff; 退職 no entra y el grupo desactivado sí', function () {
    $seed = $this->seedUsed;

    foreach (recorridoStaff() as $type => [$loginId, $pass]) {
        $staff = Staff::query()->where('login_id', $loginId)->firstOrFail();

        // Clave errónea: se queda en el login con el error del legacy
        loginAs($loginId, $pass.'x');
        expect(auth('admin')->check())->toBeFalse("{$type} (semilla {$seed})");

        loginAs($loginId, $pass)->assertRedirect('/system/select.php');
        expect(auth('admin')->id())->toBe($staff->cd)
            ->and((int) session('shop_cd'))->toBe((int) $staff->shop_cd, "{$type} tienda (semilla {$seed})");
        $this->get('/system/select.php')->assertOk();

        $this->get('/system/logout.php')->assertRedirect();
        expect(auth('admin')->check())->toBeFalse();
        $this->get('/system/select.php')->assertRedirect('/system/login.php');
        $this->get('/system/category0')->assertRedirect('/system/login.php');
    }

    // Cambio de tienda: la tienda de la sesión es la del staff con el que se entra
    $byShop = DB::table('tb_staff')->where('disp_flg', '1')->where('login_id', 'like', 'r%')
        ->whereIn('tb_staff_group_cd', DB::table('tb_staff_group')->pluck('cd'))->get()->groupBy('shop_cd');
    $shops = [['tencho_umeda', NucleoDemoSeeder::DEMO_PASSWORD], ['tencho_kyoto', NucleoDemoSeeder::DEMO_PASSWORD]];
    if ($byShop->count() > 1) {
        $shops[] = [$byShop->first()->first()->login_id, NucleoDemoSeeder::DEMO_PASSWORD];
    }
    foreach ($shops as [$loginId, $pass]) {
        loginAs($loginId, $pass)->assertRedirect('/system/select.php');
        expect((int) session('shop_cd'))->toBe((int) DB::table('tb_staff')->where('login_id', $loginId)->value('shop_cd'), "{$loginId} (semilla {$seed})")
            ->and((int) session('master_cd'))->toBe(1);
        $this->get('/system/category1')->assertOk();
        $this->get('/system/logout.php');
    }

    // 退職 (disp_flg 9): no entra, ni el de demo ni los aleatorios
    $retired = DB::table('tb_staff')->where('disp_flg', '9')->pluck('login_id');
    expect($retired)->toContain('taishoku01');
    foreach ($retired as $loginId) {
        loginAs($loginId, NucleoDemoSeeder::DEMO_PASSWORD);
        expect(auth('admin')->check())->toBeFalse("{$loginId} (semilla {$seed})");
    }
});

it('POST principales de 基本情報管理 con datos aleatorios válidos e inválidos', function () {
    $seed = $this->seedUsed;
    $msg = "semilla {$seed}";
    config(['crm.stage' => 'docker']); // borrar tiendas exige nucleo.developer
    loginAs('master', 'secreto1');

    // 店舗: edición con datos aleatorios (確認 → 登録) y con errores
    $shop = DB::table('tb_shop')->where('cd', '>', 7)->where('disp_flg', '1')->orderBy('cd')->first();
    $data = [
        'shop_cd' => $shop->cd,
        'kaishamei' => fake()->company().mt_rand(1000, 9999),
        'kaishamei_kana' => 'テストテンポ',
        'zip' => str_replace('-', '', fake()->postcode()),
        'pref' => fake()->prefecture(),
        'add' => fake()->city(),
        'tel' => '090'.fake()->numerify('########'),
        'email' => 'qa'.mt_rand(1, 9999).'@example.com',
        'tantou' => fake()->name(),
        'tantou_kana' => 'タントウ',
        'kyuyo_marume' => '15',
        'start_work_time1' => '10', 'start_work_time2' => '00', 'break_time' => '60',
    ];
    $this->post('/system/category0/shop/shop_new_confirm.php', $data)->assertOk()->assertDontSee('class="Ng"', false);
    $this->post('/system/category0/shop/shop_new_register.php', $data + ['act' => 'up'])->assertOk();
    expect(DB::table('tb_shop')->where('cd', $shop->cd)->value('kaishamei'))->toBe($data['kaishamei'], $msg);

    $bad = ['kaishamei' => '', 'kaishamei_kana' => 'ひらがな', 'zip' => '12', 'email' => 'no-es-correo', 'shop_url' => 'ftp:/x', 'tantou' => ''];
    $this->post('/system/category0/shop/shop_new_confirm.php', $bad + $data)->assertOk()->assertSee('Ng', false);
    expect(DB::table('tb_shop')->where('cd', $shop->cd)->value('kaishamei'))->toBe($data['kaishamei'], $msg);

    // 店舗削除 y 取り消し: el personal y los clientes pasan a la tienda 1
    $this->post('/system/category0/shop/shop_delete_register.php', ['shop_cd' => $shop->cd, 'delete_flg' => 'del'])->assertOk();
    expect(DB::table('tb_shop')->where('cd', $shop->cd)->value('disp_flg'))->toBe('9', $msg)
        ->and(DB::table('tb_staff')->where('shop_cd', $shop->cd)->count())->toBe(0, $msg);
    $this->post('/system/category0/shop/shop_delete_register.php', ['shop_cd' => $shop->cd, 'delete_flg' => 'recover'])->assertOk();
    expect(DB::table('tb_shop')->where('cd', $shop->cd)->value('disp_flg'))->toBe('1', $msg);
    // La tienda 1 no se borra nunca
    $this->post('/system/category0/shop/shop_delete_register.php', ['shop_cd' => 1, 'delete_flg' => 'del'])->assertOk();
    expect(DB::table('tb_shop')->where('cd', 1)->value('disp_flg'))->toBe('1');

    // エリア: alta bajo un padre aleatorio, edición y borrado (las hijas suben un nivel)
    $areas = DB::table('tb_area')->where('disp_flg', '1')->orderBy('cd')->pluck('cd');
    $parent = (int) $areas[mt_rand(0, $areas->count() - 1)];
    $name = fake()->city().'🌸';
    $this->post('/system/category0/config/area_register.php', ['upflg' => 'new', 'pid' => $parent, 'name' => $name, 'comment' => fake()->realText(30)])->assertOk();
    $new = DB::table('tb_area')->where('name', $name)->first();
    expect($new)->not->toBeNull($msg)->and((int) $new->pid)->toBe($parent);
    $this->post('/system/category0/config/area_edit.php', ['upflg' => 'new', 'pid' => $parent, 'name' => ' '])->assertOk()->assertSee('※', false);
    $this->post('/system/category0/config/area_register.php', ['upflg' => 'update', 'pid' => $parent, 'area_cd' => $new->cd, 'name' => $name.'改', 'comment' => ''])->assertOk();
    expect(DB::table('tb_area')->where('cd', $new->cd)->value('name'))->toBe($name.'改');
    $this->post('/system/category0/config/area_register.php', ['upflg' => 'del', 'del_cd' => $new->cd])->assertOk();
    expect(DB::table('tb_area')->where('cd', $new->cd)->value('disp_flg'))->toBe('9');

    // 店舗グループ: alta con kana de ancho medio (se guarda en ancho completo), edición y borrado
    $this->post('/system/category0/shop/shop_category.php', ['act' => 'new', 'title' => 'ｸﾞﾙｰﾌﾟ'.mt_rand(1, 999)])->assertOk();
    $category = DB::table('tb_shop_category')->orderByDesc('cd')->first();
    expect($category->title)->toStartWith('グループ');
    $this->post('/system/category0/shop/shop_category.php', ['act' => 'del', 'cd' => $category->cd])->assertOk();
    expect((int) DB::table('tb_shop_category')->where('cd', $category->cd)->value('flg'))->toBe(9);

    // 権限管理: matriz aleatoria para un grupo aleatorio; se lee igual que la guarda
    $group = (int) DB::table('tb_staff_group')->where('disp_flg', '1')->where('name', 'like', NucleoAleatorioSeeder::GROUP_RANDOM.'%')->value('cd');
    $contents = DB::table('tb_kengen_contents')->where('hyouji_flg', '1')->pluck('cd');
    $input = ['act' => 'update', 'staff_group' => $group];
    foreach ($contents as $cd) {
        foreach (['etsuran_flg', 'shinki_flg', 'shusei_flg', 'sakujo_flg'] as $col) {
            if (mt_rand(0, 1)) {
                $input["{$col}_{$cd}"] = '1';
            }
        }
    }
    $this->post('/system/category0/config/ajax_group_authority_register.php', $input)->assertOk();
    foreach ($contents as $cd) {
        $row = DB::table('tb_kengen')->where('tb_staff_group_cd', $group)->where('tb_kengen_contents_cd', $cd)->first();
        expect($row->etsuran_flg)->toBe(isset($input["etsuran_flg_{$cd}"]) ? '1' : '', "{$cd} {$msg}")
            ->and($row->sakujo_flg)->toBe(isset($input["sakujo_flg_{$cd}"]) ? '1' : '', "{$cd} {$msg}");
    }
    $this->get("/system/category0/config/ajax_group_authority.php?gcd={$group}")->assertOk();

    // ショートカット: marcar al azar y ordenar
    $bookmarks = DB::table('tb_bookmark')->pluck('cd')->unique();
    $marked = $bookmarks->filter(fn () => mt_rand(0, 1) === 1)->values();
    $this->post('/system/category0/config/bookmark_list.php', ['act_flg' => 'koushin'] + $marked->mapWithKeys(fn ($cd) => ["bookmark_{$cd}" => '1'])->all())->assertOk();
    expect(DB::table('tb_bookmark')->where('bookmark_flg', '1')->pluck('cd')->unique()->sort()->values()->all())->toBe($marked->sort()->values()->all(), $msg);
    $this->post('/system/category0/config/ajax_bookmark.php', $marked->mapWithKeys(fn ($cd, $i) => ["bm_{$cd}" => (string) ($i + 1)])->all())->assertOk();
    $this->get('/system/category1')->assertOk();

    // 機能設定: un bloque al azar
    $lo = mt_rand(0, 50);
    $this->post('/system/category0/config/features_config.php', ['act' => 'change_shuki_limit', 'shuki_limit1' => (string) $lo, 'shuki_limit2' => (string) ($lo + mt_rand(0, 300))])->assertOk();
    $this->post('/system/category0/config/features_config.php', ['act' => 'change_terminal_logout_time', 'terminal_logout_time' => (string) mt_rand(1, 9999)])->assertOk();

    // 基本情報確認・変更: con errores vuelve al formulario sin guardar
    $office = DB::table('tb_office')->where('cd', 1)->value('kaishamei');
    $this->post('/system/category0/config/config_confirm.php', ['kaishamei' => '', 'email' => 'mal'])->assertOk()->assertSee('Ng', false);
    expect(DB::table('tb_office')->where('cd', 1)->value('kaishamei'))->toBe($office);

    // お問い合わせ: formulario → confirmación → envío (Mail::fake); repetir el mismo verify no reenvía
    config(['crm.notify.contact' => 'soporte@example.com']);
    $contact = ['type' => fake()->randomElement(['要望', 'お問い合わせ']), 'comment' => fake()->realText(120).'😀', 'tantou_name' => fake()->name(), 'tb_shop_cd' => 1];
    $this->post('/system/contact/index.php', ['act' => 'up', 'comment' => ''] + $contact)->assertOk()->assertSee('本文を入力してください', false);
    $this->post('/system/contact/index.php', ['act' => 'up'] + $contact)->assertOk();
    $this->post('/system/contact/contact_complete.php', ['verify' => '123'] + $contact)->assertOk()->assertSee('を送信しました', false);
    $this->post('/system/contact/contact_complete.php', ['verify' => '123'] + $contact)->assertOk()->assertSee('重複エラー', false);
    Mail::assertQueued(ContactMail::class, 1); // en cola, como el resto de correos
});
