<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

require_once __DIR__ . '/helpers.php';

// Portadas de los módulos (system/category<N>/index.php) y clase pageCategory del <body> (getSelectCategoryNo)

beforeEach(function () {
    seedNucleo();
    loginAs('master', 'secreto1');
});

it('UI clásica: pinta la portada de 顧客管理 con los contadores de socios', function () {
    config(['crm.ui' => 'legacy']);
    $now = now()->timestamp;
    DB::table('tb_customer')->insert([
        ['cd' => 1, 'touroku_kubun' => '2', 'disp_flg' => '1', 'tb_shop_cd' => 1, 'touroku_date' => (string) $now, 'update_date' => '', 'mailmaga_flg' => '1'],
        ['cd' => 2, 'touroku_kubun' => '2', 'disp_flg' => '1', 'tb_shop_cd' => 1, 'touroku_date' => '1000', 'update_date' => '1000', 'mailmaga_flg' => '9'],
        ['cd' => 3, 'touroku_kubun' => '2', 'disp_flg' => '0', 'tb_shop_cd' => 1, 'touroku_date' => '1000', 'update_date' => (string) $now, 'mailmaga_flg' => '1'],
        ['cd' => 4, 'touroku_kubun' => '1', 'disp_flg' => '1', 'tb_shop_cd' => 1, 'touroku_date' => (string) $now, 'update_date' => '', 'mailmaga_flg' => '1'],
    ]);

    $this->get('/system/category1/')->assertOk()
        ->assertSee('<title>顧客管理トップ - shop</title>', false)
        ->assertSee('<body id="pTop" class="pageCategory1">', false)
        ->assertSee('src="/system/img/cover1.gif"', false)
        ->assertSee('<li class=" selected "><a href="/system/category1/"', false)
        ->assertSee('顧客登録数 総計')
        ->assertSeeInOrder(['顧客登録数 総計', '2件', '解約数', '1件', '月度 登録数', '1件'], false)
        ->assertSee('disp_flg=' . urlencode('退会済'), false);
});

it('UI clásica: 販売促進管理 cuenta los 不達 y fija su título; 5, 6 y 7 solo llevan la portada', function () {
    config(['crm.ui' => 'legacy']);
    $this->get('/system/category3/index.php')->assertOk()
        ->assertSee('<title>販売促進管理トップ -総合業務管理システム-</title>', false)
        ->assertSee('不達確定数')
        ->assertDontSee('解約数');

    DB::table('tb_base_system')->insert([
        ['cd' => 5, 'system_name' => '業務支援管理', 'system_flg' => '1', 'narabi' => 5],
        ['cd' => 7, 'system_name' => '端末管理', 'system_flg' => '1', 'narabi' => 7],
    ]);
    $this->get('/system/category5/')->assertOk()->assertSee('<title>業務支援管理トップ - shop</title>', false)
        ->assertSee('cover5.gif')->assertDontSee('顧客登録数');
    $this->get('/system/category7/')->assertOk()->assertSee('cover7.gif')->assertSee('class="pageCategory7"', false);
});

it('UI moderna: la portada lleva el módulo, los contadores enlazados al 顧客検索 y el menú en tarjetas', function () {
    $now = now()->timestamp;
    DB::table('tb_customer')->insert([
        ['cd' => 1, 'touroku_kubun' => '2', 'disp_flg' => '1', 'tb_shop_cd' => 1, 'touroku_date' => (string) $now, 'update_date' => '', 'mailmaga_flg' => '1'],
        ['cd' => 2, 'touroku_kubun' => '2', 'disp_flg' => '1', 'tb_shop_cd' => 1, 'touroku_date' => '1000', 'update_date' => '1000', 'mailmaga_flg' => '9'],
        ['cd' => 3, 'touroku_kubun' => '2', 'disp_flg' => '0', 'tb_shop_cd' => 1, 'touroku_date' => '1000', 'update_date' => (string) $now, 'mailmaga_flg' => '1'],
    ]);
    DB::table('tb_base_system_child')->insert(['cd' => 1, 'tb_base_system_cd' => 1, 'system_name' => '顧客管理', 'system_flg' => '1', 'rank' => 1]);

    $html = $this->get('/system/category1/')->assertOk()
        ->assertSee('<title>顧客管理トップ - shop</title>', false)
        ->assertSee('<body id="pTop" class="pageCategory1">', false)
        ->assertSee('data-category="1"', false)
        ->assertSee('<h1 class="crm-cover__title">顧客管理</h1>', false)
        ->assertSeeInOrder(['顧客登録数 総計', '登録数', '2', '解約数', '1', '月度 登録数', '1'], false)
        ->assertSee('disp_flg=' . urlencode('退会済'), false)
        ->assertSee('/system/category1/customer/customer_list.php', false)
        ->assertDontSee('cover1.gif')
        ->assertDontSee('/system/css/', false)
        ->getContent();

    expect($html)->toMatch('#id="selectCategory1" class="crm-rail-item"[^>]*aria-current="page"#')
        ->and($html)->toContain('<h2 class="crm-quick__title">顧客管理</h2>');

    $this->get('/system/category3/index.php')->assertOk()->assertSee('不達確定数')->assertDontSee('解約数');
});

it('category9 redirige a la agenda de reservas', function () {
    if (! Route::has('admin.reservas.timetable')) {
        $this->get('/system/category9/')->assertRedirect('/system/category9/yoyaku/time_table.php');
        Route::get('admin/reservas/timetable', fn () => 'agenda')->name('admin.reservas.timetable');
        Route::getRoutes()->refreshNameLookups();
    }
    // con la agenda del módulo de reservas migrada, va a ella
    $this->get('/system/category9/index.php')->assertRedirect(route('admin.reservas.timetable'));
});

it('pageCategory sigue el segundo tramo de la URL o la categoría del menú', function () {
    config(['crm.ui' => 'legacy']); // también comprueba la pestaña seleccionada de la cabecera clásica
    $this->get('/system/select.php')->assertSee('<body id="pTop" class="pageCategoryselect.php">', false);

    Route::middleware(['web', 'auth:admin'])->get('admin/qa-prueba', fn () => view('admin.nucleo.category-top', [
        'category' => 5, 'menuKey' => 'operaciones', 'systemName' => 'x', 'titleSuffix' => null, 'counter' => null,
    ]));
    $this->get('/admin/qa-prueba')->assertSee('<body id="pTop" class="pageCategory5">', false);

    // config/menu sin 'category': la del mapa de portadas (promocion → 3)
    config(['menu.promocion' => ['blocks' => []]]);
    Route::middleware(['web', 'auth:admin'])->get('admin/qa-promo', fn () => view('admin.nucleo.category-top', [
        'category' => 3, 'menuKey' => 'promocion', 'systemName' => 'x', 'titleSuffix' => null, 'counter' => null,
    ]));
    $this->get('/admin/qa-promo')->assertSee('<body id="pTop" class="pageCategory3">', false)
        ->assertSee('<li class=" selected "><a href="/system/category3/"', false);
});

it('el contador de socios da los 9 valores del legacy (total, mes y día) en una sola consulta', function () {
    $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-15 12:00:00', 'Asia/Tokyo'));
    $now = now();
    $hoy = (string) $now->copy()->startOfDay()->addMinute()->timestamp;
    $mes = (string) $now->copy()->startOfMonth()->addMinute()->timestamp;
    $viejo = (string) $now->copy()->subYears(2)->timestamp;
    $fila = fn (int $cd, string $disp, string $alta, string $mod, string $mail = '1', int $shop = 1, string $kubun = '2') => [
        'cd' => $cd, 'touroku_kubun' => $kubun, 'disp_flg' => $disp, 'tb_shop_cd' => $shop,
        'touroku_date' => $alta, 'update_date' => $mod, 'mailmaga_flg' => $mail,
    ];
    DB::table('tb_shop')->insert(['cd' => 2, 'master_cd' => 1, 'kaishamei' => '支店', 'disp_flg' => '1']);
    DB::table('tb_customer')->insert([
        $fila(1, '1', $hoy, ''),                 // alta de hoy
        $fila(2, '1', $mes, $mes),               // alta del mes
        $fila(3, '1', $viejo, $viejo),           // alta antigua
        $fila(4, '1', '2020/01/01', 'x'),        // fechas no numéricas: solo en el total
        $fila(5, '1', '', ''),                   // fechas vacías
        $fila(6, '0', $viejo, $hoy),             // 退会 hoy
        $fila(7, '0', $viejo, $viejo),           // 退会 antiguo
        $fila(8, '1', $viejo, $mes, '9'),        // 不達 del mes
        $fila(9, '1', $viejo, 'abc', '9'),       // 不達 con fecha rota
        $fila(10, '9', $hoy, $hoy),              // borrado: no cuenta
        $fila(11, '1', $hoy, $hoy, '1', 1, '1'), // no socio
        $fila(12, '1', $hoy, $hoy, '9', 2),      // otra tienda
        $fila(13, '0', $viejo, $hoy, '1', 2),
    ]);
    $esperado = fn (array $todo, array $mesV, array $dia) => [
        'all' => array_combine(['add', 'del1', 'del2'], $todo),
        'month' => array_combine(['add', 'del1', 'del2'], $mesV),
        'day' => array_combine(['add', 'del1', 'del2'], $dia),
    ];
    $contar = fn () => collect($this->get('/system/category1/')->assertOk()->viewData('counter')['counts'])
        ->map(fn ($c) => ['add' => $c['add'], 'del1' => $c['del1'], 'del2' => $c['del2']])->all();

    DB::enableQueryLog();
    // master: todas las tiendas
    expect($contar())->toBe($esperado([8, 3, 3], [3, 2, 2], [2, 2, 1]));
    expect(collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'from "tb_customer"'))->count())->toBe(1);

    // staff de la tienda 1: solo su tienda
    DB::table('tb_staff')->insert(['cd' => 2, 'office_cd' => 1, 'shop_cd' => 1, 'login_id' => 'tienda1', 'login_pass' => 'clave1', 'name' => '店員', 'disp_flg' => '1']);
    $this->get('/system/logout.php');
    app('auth')->forgetGuards();
    loginAs('tienda1', 'clave1');
    expect($contar())->toBe($esperado([7, 2, 2], [2, 1, 1], [1, 1, 0]));
});
