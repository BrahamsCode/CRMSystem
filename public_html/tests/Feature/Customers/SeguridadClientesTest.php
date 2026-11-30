<?php

require_once __DIR__ . '/../Reservations/helpers.php';

use Illuminate\Routing\Route as RouteItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// Endurecimiento S2 (Doc/qa/seguridad-clientes.md): rutas sin sesión, permisos de 売上管理 y acceso entre tiendas

/** Rutas del grupo S2 (clientes, ventas, reservas, working) salvo las públicas de r/ y reserve/ */
function s2PanelRoutes(): array
{
    $prefixes = ['admin.clientes.', 'admin.ventas.', 'admin.reservas.', 'admin.operaciones.working.',
        'legacy.clientes.', 'legacy.reservas.', 'legacy.ventas.', 'legacy.operaciones.working-'];

    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RouteItem $r) => collect($prefixes)->contains(fn ($p) => str_starts_with((string) $r->getName(), $p)))
        ->values()->all();
}

/** Tienda 2 con su empleado 20 (no master), con todos los permisos de las pantallas de S2 */
function s2SecondShopStaff(): void
{
    DB::table('tb_shop')->insert(['cd' => 2, 'master_cd' => 1, 'kaishamei' => '梅田店', 'disp_flg' => '1']);
    DB::table('tb_staff_group')->insert(['cd' => 5, 'name' => '店長', 'disp_flg' => '1']);
    $contents = [18, 20, 1001, 1002, 1013, 1026, 1027, 1028, 1029, 1033];
    DB::table('tb_kengen_contents')->insert(array_map(fn ($cd) => ['cd' => $cd, 'name' => "c{$cd}", 'hyouji_flg' => '1'], $contents));
    DB::table('tb_kengen')->insert(array_map(fn ($cd) => ['cd' => $cd, 'tb_staff_group_cd' => 5, 'tb_kengen_contents_cd' => $cd,
        'etsuran_flg' => '1', 'shinki_flg' => '1', 'shusei_flg' => '1', 'sakujo_flg' => '1'], $contents));
    DB::table('tb_staff')->insert(['cd' => 20, 'office_cd' => 1, 'shop_cd' => 2, 'login_id' => 'umeda', 'login_pass' => 'x',
        'name' => '梅田 担当', 'disp_flg' => '1', 'tb_staff_group_cd' => 5]);
}

function s2LoginAs(string $loginId): void
{
    test()->get('/system/logout.php');
    loginAs($loginId, 'x');
}

beforeEach(function () {
    reservasLogin(); // tienda 1, master (cd 1) y 山田 (cd 10)
});

it('ninguna ruta del panel de S2 responde 200 sin sesión del personal', function () {
    $this->get('/system/logout.php');
    $routes = s2PanelRoutes();
    expect(count($routes))->toBeGreaterThan(300);

    // Todas con el guard del personal (auth:admin); una petición real a una de cada 20 (todas tardarían ~6 min)
    foreach ($routes as $i => $route) {
        expect(collect($route->gatherMiddleware())->contains(fn ($m) => $m === 'auth:admin'))->toBeTrue($route->uri());
        if ($i % 20 !== 0) {
            continue;
        }
        $uri = '/' . preg_replace('/\{[^}]+\}/', '1', $route->uri());
        $method = in_array('GET', $route->methods(), true) ? 'get' : 'post';
        expect($this->{$method}($uri)->getStatusCode())->not->toBe(200, "{$method} {$uri}");
    }
});

it('売上管理 exige el permiso del menú también por URL directa', function () {
    DB::table('tb_staff_group')->insert(['cd' => 6, 'name' => '一般', 'disp_flg' => '1']);
    DB::table('tb_kengen_contents')->insert(['cd' => 1033, 'name' => '売上管理', 'hyouji_flg' => '1']);
    DB::table('tb_kengen')->insert(['cd' => 1, 'tb_staff_group_cd' => 6, 'tb_kengen_contents_cd' => 1033,
        'etsuran_flg' => '0', 'shinki_flg' => '0', 'shusei_flg' => '0', 'sakujo_flg' => '0']);
    DB::table('tb_staff')->where('cd', 10)->update(['tb_staff_group_cd' => 6]);
    s2LoginAs('staff10');

    foreach (['karute_new.php', 'karute_new_frm.php', 'karute_delete_list.php', 'karute_menu.php', 'karute_waribiki.php',
        'keihi.php', 'staff_total.php', 'report.php'] as $page) {
        $this->get("/system/category1/karute_menu/{$page}")->assertForbidden();
    }
    $this->post('/system/category1/karute_menu/ajax_staffTotal.php', ['staff_cd' => 10])->assertForbidden();

});

it('売上管理: con 閲覧 entra en los informes, pero no en 作成', function () {
    DB::table('tb_staff_group')->insert(['cd' => 6, 'name' => '一般', 'disp_flg' => '1']);
    DB::table('tb_kengen_contents')->insert(['cd' => 1033, 'name' => '売上管理', 'hyouji_flg' => '1']);
    DB::table('tb_kengen')->insert(['cd' => 1, 'tb_staff_group_cd' => 6, 'tb_kengen_contents_cd' => 1033,
        'etsuran_flg' => '1', 'shinki_flg' => '0', 'shusei_flg' => '0', 'sakujo_flg' => '0']);
    DB::table('tb_staff')->where('cd', 10)->update(['tb_staff_group_cd' => 6]);
    s2LoginAs('staff10');

    $this->get('/system/category1/karute_menu/report.php')->assertOk();
    $this->get('/system/category1/karute_menu/karute_new.php')->assertForbidden();
});

it('un empleado de otra tienda no borra ventas ni ve las de personal ajeno', function () {
    s2SecondShopStaff();
    $sale = fn (int $cd, int $form, int $shop, array $extra) => DB::table('tb_customer_sub')->insert($extra + [
        'cd' => $cd, 'tb_customer_cd' => 500, 'tb_search_cate_cd' => -1, 'tb_search_form_cd' => $form, 'disp_flg' => '1',
        'category_inner_group' => (string) $shop, 'touroku_date' => (string) strtotime('2026-11-10 12:00'), 'update_date' => '2026/11/10',
        'int_data' => $shop,
    ]);
    // Cuenta 1 de la tienda 1 (empleado 10) y cuenta 2 de la tienda 2 (empleado 20)
    $sale(1, -1, 1, ['text_data' => '山田', 'array_data' => '10', 'rank' => 0]);
    $sale(2, -5, 1, ['float_data' => 98765, 'rank' => 98765]);
    $sale(3, -1, 2, ['text_data' => '梅田 担当', 'array_data' => '20', 'rank' => 0]);
    $sale(4, -5, 2, ['float_data' => 4321, 'rank' => 4321]);
    s2LoginAs('umeda');

    $this->post('/system/category1/karute_menu/ajax_staffTotal.php', ['staff_cd' => 10, 'date1' => '2026/11/01', 'date2' => '2026/11/30'])
        ->assertOk()->assertDontSee('98,765');

    $this->post(route('admin.ventas.sales.destroy'), ['act' => 'del', 'cd' => 500, 'group' => '1']);
    expect(DB::table('tb_customer_sub')->where('category_inner_group', '1')->pluck('disp_flg')->unique()->all())->toBe(['1']);

    // La de su tienda sí la borra
    $this->post(route('admin.ventas.sales.destroy'), ['act' => 'del', 'cd' => 500, 'group' => '2']);
    expect(DB::table('tb_customer_sub')->where('category_inner_group', '2')->pluck('disp_flg')->unique()->all())->toBe(['9']);
});

it('un empleado de otra tienda no ve ni toca el 予約管理 simple de la tienda 1', function () {
    s2SecondShopStaff();
    DB::table('tb_reserve_name')->insert(['cd' => 7, 'reserve_cate_name' => '本店カテゴリー', 'tb_shop_cd' => 1, 'disp_flg' => '1']);
    DB::table('tb_reserve')->insert(['cd' => 70, 'shop_cd' => '1', 'user_name' => '本店 予約者', 'user_tel' => '090-0000-0001',
        'reserve_time' => (string) strtotime('2026-12-05 10:00'), 'reserve_flg' => '1']);
    s2LoginAs('umeda');

    $this->get('/system/category3/reservation/reserve_detail.php?reserve_cd=70')->assertNotFound();
    $this->post('/system/category3/reservation/reserve_change_status.php', ['reserve_cd' => 70, 'act' => 'del'])->assertNotFound();
    $this->post('/system/category3/reservation/reserve_new_confirm.php', ['act' => 'up', 'reserve_cd' => 70])->assertNotFound();
    expect(DB::table('tb_reserve')->where('cd', 70)->value('reserve_flg'))->toBe('1');

    $this->get('/system/category3/reservation/category_entry.php?cd=7')->assertOk()->assertDontSee('本店カテゴリー');
    $this->post('/system/category3/reservation/category_register.php', ['act' => 'up', 'cd' => 7, 'cate_name' => '乗っ取り']);
    $this->post('/system/category3/reservation/category_delete.php', ['cd' => 7, 'delete_flg' => '1']);
    expect(DB::table('tb_reserve_name')->where('cd', 7)->first(['reserve_cate_name', 'tb_shop_cd', 'disp_flg']))
        ->toEqual((object) ['reserve_cate_name' => '本店カテゴリー', 'tb_shop_cd' => 1, 'disp_flg' => '1']);
});

it('un empleado de otra tienda no abre, mueve ni cancela reservas del 予約表 de la tienda 1', function () {
    s2SecondShopStaff();
    DB::table('tb_yoyaku_uketsuke_day')->insert(['cd' => 300, 'tb_staff_cd' => 10, 'moushikomi_date' => '2026/12/05',
        'start_time' => 36000, 'end_time' => 72000, 'people' => 1, 'hyouji_flg' => '1', 'disp_flg' => '1']);
    DB::table('tb_yoyaku')->insert(['cd' => 900, 'tb_yoyaku_uketsuke_day_cd' => 300, 'start_time' => 36000, 'end_time' => 39600,
        'name' => '本店 予約客', 'tel' => '090-0000-0002', 'people' => 1, 'hyouji_flg' => '1', 'disp_flg' => '1']);
    s2LoginAs('umeda');
    $sess = session()->getId();

    $this->post('/system/category9/yoyaku/ajax_time_table.php', ['cd' => 900])->assertSee('ERROR:01')->assertDontSee('本店 予約客');
    $this->get('/system/category9/yoyaku/ajax_getYoyakuDatetimeForm.php?cd=900')->assertNotFound();
    $this->get('/system/category9/yoyaku/related_customer.php?yoyaku_cd=900')->assertDontSee('本店 予約客');
    $this->get("/system/category9/yoyaku/ajax_yoyaku_register.php?cd=900&act=del&sess={$sess}")->assertSee('不正アクセス');
    $this->get('/system/category9/yoyaku/ajax_move_objs.php?cd=900&newStaff=20&objs=1')->assertSee('不正アクセス');
    $this->post('/system/category9/yoyaku/ajax_related_customer.php', ['yoyaku_cd' => 900, 'customer_cd' => 1]);

    expect(DB::table('tb_yoyaku')->where('cd', 900)->first(['disp_flg', 'tb_yoyaku_uketsuke_day_cd', 'tb_customer_cd']))
        ->toEqual((object) ['disp_flg' => '1', 'tb_yoyaku_uketsuke_day_cd' => 300, 'tb_customer_cd' => null]);

    // 店舗毎予約数: solo su tienda
    $this->get('/system/category9/yoyaku/view_shop.php?d=20261201')->assertOk()->assertSee('梅田店')->assertDontSee('本店');
});

it('model1_select: lo que llega de la petición va entrecomillado en el WHERE que ejecuta la メール de S3', function () {
    DB::table('tb_search_cate')->insert(['cd' => 5, 'name' => 'カルテ', 'category' => 'category1', 'disp_flg' => '1', 'rank' => 1]);
    DB::table('tb_search_form')->insert(['cd' => 53, 'tb_search_cate_cd' => 5, 'name' => '施術内容', 'form_type' => 'ラジオボタン',
        'titles' => 'A<>B', 'disp_flg' => '1', 'rank' => 1]);
    \App\Models\Customers\Customer::factory()->count(2)->create();
    $audience = app(\App\Services\Promotions\MailAudience::class);

    foreach ([
        'field=sex&value=' . urlencode("x'); DELETE FROM tb_customer; --") . '&option=A',
        'field=job&value=' . urlencode("\' OR 1=1 --") . '&option=' . urlencode("'||(SELECT 1)||'"),
        'field=age&value=' . urlencode('1; DROP TABLE tb_customer') . '&option=' . urlencode("%' OR '1'='1"),
    ] as $condition) {
        $uniqid = $this->post('/system/category1/shukei/model1_select.php', ['f' => '53', 'cond' => '0',
            'otherCondition' => $condition, 'conditionText' => 'x'])->assertOk()->getContent();
        // Se ejecuta sin error y no devuelve a nadie (ningún socio tiene esas respuestas)
        expect($audience->query($uniqid)->count())->toBe(0);
    }
    expect(DB::table('tb_customer')->count())->toBe(2);
});
