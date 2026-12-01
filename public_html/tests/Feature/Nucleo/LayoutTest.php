<?php

use App\Models\Staff;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

require_once __DIR__ . '/helpers.php';

// Layout del panel (moderno con CRM_UI=moderna, el del legacy con CRM_UI=legacy), システム選択, permisos cKengen y estáticos

it('UI clásica: muestra システム選択 con los módulos activos en orden, sin 女の子管理', function () {
    config(['crm.ui' => 'legacy']);
    seedNucleo();
    DB::table('tb_base_system')->insert(['cd' => 4, 'system_name' => 'ホームページ管理', 'system_flg' => '1', 'narabi' => 4]);
    loginAs('master', 'secreto1');

    $html = $this->get('/system/select.php')
        ->assertOk()
        ->assertSee('<title>システム選択 - shop</title>', false)
        ->assertSee('■機能選択')
        ->assertSee('<div class="wrap oneColumn">', false)
        ->assertDontSee('<div class="functionSelect">', false) // en システム選択 no hay pestañas de cabecera
        ->assertSee('/system/logout.php', false)
        ->assertDontSee('総合トップ')
        ->getContent();

    expect($html)->toContain('id="functionSelect_1"')
        ->and($html)->toContain('id="functionSelect_0"')
        ->and($html)->toContain('id="functionSelect_12"')
        ->and($html)->not->toContain('id="functionSelect_8"')
        ->and($html)->not->toContain('id="functionSelect_4"') // ホームページ管理: descartada
        ->and($html)->not->toContain('id="functionSelect_2"')
        ->and(strpos($html, 'functionSelect_1"'))->toBeLessThan(strpos($html, 'functionSelect_3"'))
        ->and($html)->toContain('Copyright&nbsp;&copy;&nbsp;shop');
});

it('oculta 基本情報管理 y SNS管理 a quien no es master ni tiene el permiso', function () {
    seedNucleo();
    DB::table('tb_staff')->insert(['cd' => 2, 'shop_cd' => 1, 'login_id' => 'tanaka', 'login_pass' => 'p', 'disp_flg' => '1', 'tb_staff_group_cd' => 5]);
    DB::table('tb_staff_group')->insert(['cd' => 5, 'name' => 'スタッフ', 'disp_flg' => '1']);
    DB::table('tb_kengen_contents')->insert([['cd' => 1034, 'name' => 'SNS管理', 'hyouji_flg' => '1'], ['cd' => 1001, 'name' => '会員登録', 'hyouji_flg' => '1']]);
    DB::table('tb_kengen')->insert(['cd' => 1, 'tb_staff_group_cd' => 5, 'tb_kengen_contents_cd' => 1001, 'etsuran_flg' => '1', 'shinki_flg' => '0', 'shusei_flg' => '0', 'sakujo_flg' => '0']);

    loginAs('tanaka', 'p');
    $html = $this->get('/system/select.php')->assertOk()->getContent();

    expect($html)->toContain('id="functionSelect_1"')
        ->and($html)->not->toContain('id="functionSelect_0"')
        ->and($html)->not->toContain('id="functionSelect_12"');
});

it('UI clásica: arma la página de un módulo con cabecera, pestañas, menú lateral y pie', function () {
    config(['crm.ui' => 'legacy']);
    seedNucleo();
    loginAs('master', 'secreto1');

    $html = $this->get('/system/category0')
        ->assertOk()
        ->assertSee('<title>基本情報管理トップ -総合業務管理システム-</title>', false)
        ->assertSee('<body id="pTop" class="pageCategory0">', false)
        ->assertSee('<div class="wrap">', false)
        ->assertSee('<p class="loginName0">', false)
        ->assertSee('管理者')
        ->assertSee('<dl class="ac1 accordionBlock">', false)
        ->assertSee('/system/category0/config/features_config.php', false)
        ->assertSee('/system/category0/shop/shop_list.php', false)
        ->assertSee('/system/img/cover0.gif', false)
        ->assertSee('総合トップ')
        ->assertSee("xhr.setRequestHeader('X-CSRF-TOKEN'", false)
        ->getContent();

    // Pestañas: el módulo actual seleccionado; los de mantenimiento ocultos sin soporte ni IP de desarrollo
    expect($html)->toContain('<li class=" selected "><a href="/system/category0/" id="selectCategory0">')
        ->and($html)->toContain('id="selectCategory1"')
        ->and($html)->not->toContain('システム管理')
        ->and($html)->not->toContain('店舗新規登録');
});

it('muestra los menús de mantenimiento con STAGE=docker', function () {
    config(['crm.stage' => 'docker']);
    seedNucleo();
    loginAs('master', 'secreto1');

    $this->get('/system/category0')->assertSee('システム管理')->assertSee('店舗新規登録');
});

it('aplica la matriz cKengen a los Gates <modulo>.<acción> y kengen', function () {
    seedNucleo();
    DB::table('tb_staff_group')->insert([['cd' => 5, 'name' => 'A', 'disp_flg' => '1']]);
    DB::table('tb_kengen_contents')->insert([['cd' => 1001, 'name' => '会員登録', 'hyouji_flg' => '1'], ['cd' => 1033, 'name' => '売上管理', 'hyouji_flg' => '1']]);
    DB::table('tb_kengen')->insert([
        ['cd' => 1, 'tb_staff_group_cd' => 5, 'tb_kengen_contents_cd' => 1001, 'etsuran_flg' => '1', 'shinki_flg' => '1', 'shusei_flg' => '0', 'sakujo_flg' => '0'],
        ['cd' => 2, 'tb_staff_group_cd' => 5, 'tb_kengen_contents_cd' => 1033, 'etsuran_flg' => '1', 'shinki_flg' => '0', 'shusei_flg' => '0', 'sakujo_flg' => '0'],
    ]);
    DB::table('tb_staff')->insert([
        ['cd' => 2, 'shop_cd' => 1, 'login_id' => 'grupo', 'login_pass' => 'p', 'disp_flg' => '1', 'tb_staff_group_cd' => 5],
        ['cd' => 3, 'shop_cd' => 1, 'login_id' => 'singrupo', 'login_pass' => 'p', 'disp_flg' => '1', 'tb_staff_group_cd' => null],
    ]);

    $grupo = Gate::forUser(Staff::find(2));
    expect($grupo->allows('clientes.view'))->toBeTrue()
        ->and($grupo->allows('clientes.create'))->toBeTrue()
        ->and($grupo->allows('clientes.delete'))->toBeFalse()
        ->and($grupo->allows('ventas.delete'))->toBeFalse()
        ->and($grupo->allows('kengen.1033.1'))->toBeTrue()
        ->and($grupo->allows('kengen', [1033, 4]))->toBeFalse()
        ->and($grupo->allows('kengen', [[1033, 4], [1001, 2]]))->toBeTrue()
        ->and($grupo->allows('nucleo.master'))->toBeFalse();

    // Sin filas en tb_kengen: todos los permisos (fallback abierto del legacy)
    expect(Gate::forUser(Staff::find(3))->allows('ventas.delete'))->toBeTrue();

    // master: todo, salvo las banderas de soporte/IP
    $master = Gate::forUser(Staff::find(1));
    expect($master->allows('ventas.delete'))->toBeTrue()
        ->and($master->allows('kengen', [9999, 4]))->toBeTrue()
        ->and($master->allows('nucleo.maintenance'))->toBeFalse();
});

it('sirve los estáticos del legacy en sus URL absolutas', function () {
    $this->get('/system/css/mainStyle.css')->assertOk()->assertHeader('Content-Type', 'text/css; charset=utf-8');
    $this->get('/system/js/jquery-1.3.2.min.js')->assertOk();
    $this->get('/system/css/no-existe.css')->assertNotFound();
    $this->get('/system/css/../../index.php.css')->assertNotFound();
});

it('sirve /hp/uploads desde el disco public de Storage', function () {
    Storage::fake('public');
    Storage::disk('public')->put('hp/uploads/c6/banner/a.png', UploadedFile::fake()->image('a.png')->getContent());

    $this->get('/hp/uploads/c6/banner/a.png')->assertOk();
    $this->get('/hp/uploads/c6/banner/nada.png')->assertNotFound();
});

it('/hp/uploads no deja ejecutar un HTML o SVG subido en el dominio del CRM (las imágenes, igual)', function () {
    Storage::fake('public');
    Storage::disk('public')->put('hp/uploads/c6/a.png', UploadedFile::fake()->image('a.png')->getContent());
    Storage::disk('public')->put('hp/uploads/c6/x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
    Storage::disk('public')->put('hp/uploads/c6/x.html', '<script>alert(1)</script>');

    $this->get('/hp/uploads/c6/a.png')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeaderMissing('Content-Security-Policy');
    $this->get('/hp/uploads/c6/x.svg')->assertOk()->assertHeader('Content-Security-Policy', 'sandbox');
    $this->get('/hp/uploads/c6/x.html')->assertOk()->assertHeader('Content-Security-Policy', 'sandbox');
    $this->get('/hp/uploads/c6/..%2F..%2F.env')->assertNotFound();
});

it('renderiza legacy-popup y legacy con y sin wrapClass y body_class', function () {
    seedNucleo();
    $this->actingAs(Staff::find(1), 'admin');

    $sin = Illuminate\Support\Facades\Blade::render("@extends('layouts.legacy-popup')\n@section('title', 'T')\n@section('content')<p>hola</p>@endsection");
    expect($sin)->toContain('<div class="wrap">')
        ->and($sin)->toContain('<body id="pTop" class="pageCategory">')
        ->and($sin)->toContain('<p>hola</p>');

    $con = Illuminate\Support\Facades\Blade::render("@extends('layouts.legacy-popup')\n@section('wrapClass', 'customerDetail')\n@section('body_class', 'popup')\n@section('content')<p>hola</p>@endsection");
    expect($con)->toContain('<div class="wrap customerDetail">')
        ->and($con)->toContain('class="pageCategory popup"');

    $layout = Illuminate\Support\Facades\Blade::render("@extends('layouts.legacy')\n@section('menu', 'base')\n@section('wrapClass', 'yoyakuWrap')\n@section('content')<p>hola</p>@endsection");
    expect($layout)->toContain('<div class="wrap yoyakuWrap">')
        ->and($layout)->toContain('<body id="pTop" class="pageCategory0">');
});

it('no deja pasar a master en las condiciones (*.enabled, nucleo.*), sí en los permisos', function () {
    seedNucleo();
    Gate::define('prueba.app.enabled', fn (Staff $staff) => false);
    Gate::define('prueba.app-y-permiso.enabled', fn (Staff $staff) => Gate::forUser($staff)->allows('kengen.1035.1'));
    Gate::define('prueba.permiso', fn (Staff $staff) => false);

    $master = Gate::forUser(Staff::find(1));
    expect($master->allows('prueba.app.enabled'))->toBeFalse()
        ->and($master->allows('prueba.app-y-permiso.enabled'))->toBeTrue()
        ->and($master->allows('prueba.permiso'))->toBeTrue()
        ->and($master->allows('nucleo.support'))->toBeFalse();
});

it('calcula etiquetas del menú con label_from y title_from', function () {
    seedNucleo();
    config(['menu.prueba' => ['category' => 0, 'blocks' => [[
        'title' => 'Fijo', 'title_from' => [\Tests\Feature\Nucleo\MenuText::class, 'title'],
        'links' => [['label' => 'オススメ管理', 'label_from' => [\Tests\Feature\Nucleo\MenuText::class, 'empty'], 'url' => '/a'],
                    ['label' => 'x', 'label_from' => [\Tests\Feature\Nucleo\MenuText::class, 'title'], 'url' => '/b']],
    ]]]]);

    $menu = app(\App\Services\Nucleo\LegacyUi::class)->menu('prueba', Staff::find(1));

    expect($menu['blocks'][0]['title'])->toBe('おすすめ')
        ->and(array_column($menu['blocks'][0]['links'], 'label'))->toBe(['オススメ管理', 'おすすめ']);
});

it('UI clásica: fuerza la UI 1 en una pantalla con @section(ui_version)', function () {
    config(['crm.ui' => 'legacy']);
    seedNucleo();
    loginAs('master', 'secreto1');
    $dir = storage_path('framework/testing/qa-views');
    @mkdir($dir, 0777, true);
    $cuerpo = "@section('title', 't')\n@section('menu', 'base')\n@section('content')\n<p>x</p>\n@endsection\n";
    file_put_contents("$dir/ui1.blade.php", "@extends('layouts.legacy')\n@section('ui_version', '1')\n" . $cuerpo);
    file_put_contents("$dir/ui2.blade.php", "@extends('layouts.legacy')\n" . $cuerpo);
    \Illuminate\Support\Facades\View::addNamespace('qa', $dir);
    \Illuminate\Support\Facades\Route::middleware(['web', 'auth:admin'])->get('admin/qa-ui1', fn () => view('qa::ui1'));
    \Illuminate\Support\Facades\Route::middleware(['web', 'auth:admin'])->get('admin/qa-ui2', fn () => view('qa::ui2'));

    // admin_master de seedNucleo = UI 2
    $this->get('/admin/qa-ui1')->assertSee('/system/css/import.css', false)->assertSee('/system/img/logo.gif', false)
        ->assertDontSee('mainStyle.css');
    $this->get('/admin/qa-ui2')->assertSee('/system/css/mainStyle.css', false)->assertSee('/system/img/v2/logo.png', false);
});

it('/hp/uploads: el tipo sale de la extensión y un .jpg con HTML no se sirve como documento activo (revisión cruzada de S4, #1)', function () {
    Storage::fake('public');
    // lo que puede dejar una subida pública que guarda el original sin recodificar (mpa_albumUpdate.php)
    Storage::disk('public')->put('hp/uploads/c1/photoalbum/9/0_moto.jpg', '<html><body><script>alert(document.domain)</script></body></html>');
    Storage::disk('public')->put('hp/uploads/c1/photoalbum/9/1.jpg', UploadedFile::fake()->image('a.jpg')->getContent());
    Storage::disk('public')->put('hp/uploads/c6/a.css', 'body { color: red; }');
    Storage::disk('public')->put('hp/uploads/c6/sin.txt', '<script>alert(1)</script>');

    $falso = $this->get('/hp/uploads/c1/photoalbum/9/0_moto.jpg')->assertOk();
    expect($falso->headers->get('Content-Type'))->toBe('image/jpeg')
        ->and($falso->headers->get('Content-Security-Policy'))->toBe('sandbox')
        ->and($falso->headers->get('X-Content-Type-Options'))->toBe('nosniff');

    $real = $this->get('/hp/uploads/c1/photoalbum/9/1.jpg')->assertOk();
    expect($real->headers->get('Content-Type'))->toBe('image/jpeg')
        ->and($real->headers->has('Content-Security-Policy'))->toBeFalse();

    expect($this->get('/hp/uploads/c6/a.css')->headers->get('Content-Type'))->toBe('text/css; charset=utf-8');
    // extensión fuera de la lista: con sandbox siempre
    expect($this->get('/hp/uploads/c6/sin.txt')->headers->get('Content-Security-Policy'))->toBe('sandbox');
});

it('権限: un staff de un grupo desactivado no recibe todos los permisos (revisión cruzada de S4, #3)', function () {
    seedNucleo();
    DB::table('tb_staff_group')->insert(['cd' => 900, 'name' => '退職者', 'disp_flg' => '9']);
    DB::table('tb_kengen_contents')->insert(['cd' => 1001, 'name' => '会員登録', 'hyouji_flg' => '1']);
    DB::table('tb_kengen')->insert(['cd' => 1, 'tb_staff_group_cd' => 900, 'tb_kengen_contents_cd' => 1001,
        'etsuran_flg' => '', 'shinki_flg' => '', 'shusei_flg' => '', 'sakujo_flg' => '']);
    DB::table('tb_staff')->insert(['cd' => 2, 'office_cd' => 1, 'shop_cd' => 1, 'login_id' => 'ex', 'login_pass' => 'secreto2',
        'name' => '元店員', 'disp_flg' => '1', 'tb_staff_group_cd' => 900]);

    // Hoy (como cKengen del legacy): grupo desactivado → matriz vacía → todos los permisos
    expect(Gate::forUser(Staff::find(2))->allows('kengen.1001.4'))->toBeFalse();
})->skip('Revisión cruzada de S4, #3: paridad con cKengen; lo decide Japón (Doc/qa/para-japon.md §2). Cambiarlo puede dejar sin acceso a usuarios reales.');

it('los JS comunes del legacy no arman URL con location.hostname: perderían el puerto (S2: popUpWinReloadClose en :8081)', function () {
    // JS comunes del layout (S1); recorrer todo public/legacy en el volumen montado tarda >10 s
    $files = collect(Symfony\Component\Finder\Finder::create()->files()->name('*.js')
        ->in([public_path('legacy/system/js'), public_path('legacy/common/js')]));

    // "//" + location.hostname → protocolo + host sin puerto; location.host lo incluye (en producción, puerto 80, da lo mismo)
    $offending = $files->filter(fn ($f) => preg_match('#["\']//["\']\s*\+\s*location\.hostname#', $f->getContents()))
        ->map(fn ($f) => $f->getRelativePathname())->values()->all();

    expect($offending)->toBe([])
        ->and(File::get(public_path('legacy/system/js/popInline.js')))->toContain('location.protocol + "//" + location.host + location.pathname');
});

// ── UI moderna (CRM_UI=moderna, por defecto): mismo contrato de secciones, shell nuevo ─────────────────────

it('UI moderna: システム選択 en tarjetas con los mismos módulos y el mismo orden, sin CSS del legacy', function () {
    seedNucleo();
    DB::table('tb_base_system')->insert(['cd' => 4, 'system_name' => 'ホームページ管理', 'system_flg' => '1', 'narabi' => 4]);
    loginAs('master', 'secreto1');

    $html = $this->get('/system/select.php')
        ->assertOk()
        ->assertSee('<title>システム選択 - shop</title>', false)
        ->assertSee('<html lang="ja" data-ui="moderna">', false)
        ->assertSee('<body id="pTop" class="pageCategoryselect.php">', false)
        ->assertSee('機能選択')
        ->assertSee('ご利用になりたい機能を選択してください。')
        ->assertSee('/system/logout.php', false)
        ->assertDontSee('/system/css/', false)
        ->getContent();

    expect($html)->toContain('id="functionSelect_1"')
        ->and($html)->toContain('id="functionSelect_0"')
        ->and($html)->toContain('id="functionSelect_12"')
        ->and($html)->not->toContain('id="functionSelect_8"')
        ->and($html)->not->toContain('id="functionSelect_4"')
        ->and($html)->not->toContain('id="functionSelect_2"')
        ->and(strpos($html, 'functionSelect_1"'))->toBeLessThan(strpos($html, 'functionSelect_3"'))
        ->and($html)->toContain('href="category1/"')
        // el rail lleva los mismos módulos que las pestañas del legacy, sin menú de módulo
        ->and($html)->toContain('id="selectCategory1"')
        ->and($html)->not->toContain('id="selectCategory8"')
        ->and($html)->not->toContain('class="crm-side"')
        ->and($html)->toContain('Copyright &copy; shop');
});

it('UI moderna: la página de un módulo lleva rail, menú del módulo con permisos, barra superior y las librerías del legacy, sin sus CSS', function () {
    seedNucleo();
    loginAs('master', 'secreto1');

    $html = $this->get('/system/category0/shop/shop_list.php')
        ->assertOk()
        ->assertSee('data-category="0"', false)
        ->assertSee('<body id="pTop" class="pageCategory0">', false)
        ->assertSee('<div class="wrap">', false)
        ->assertSee('<p class="loginName0"><b>LOGIN NAME</b><span>管理者</span></p>', false)
        ->assertSee('ac1 accordionBlock crm-group', false)
        ->assertSee('/system/category0/config/features_config.php', false)
        ->assertSee('総合トップ')
        ->assertSee('/system/logout.php', false)
        ->assertSee("window.open('/system/contact/?wintype=no_headers'", false)
        ->assertSee('/system/js/jquery-1.11.2.min.js', false) // shop_list pide su jQuery con @section('jquery')
        ->assertSee('/system/js/jquery-ui-1.11.4.min.js', false)
        ->assertSee('/system/js/jquery.alerts.js', false)
        ->assertSee("xhr.setRequestHeader('X-CSRF-TOKEN'", false)
        ->assertSee('accordion.crmShim', false)
        ->assertDontSee('/system/css/', false)
        ->getContent();

    // Rail: el módulo actual marcado; menú: el bloque de la página abierto y su enlace marcado
    expect($html)->toMatch('#<a href="/system/category0/" id="selectCategory0" class="crm-rail-item"[^>]*aria-current="page"#')
        ->and($html)->toMatch('#<a href="/system/category0/shop/shop_list.php"\s*aria-current="page">#')
        ->and($html)->toMatch('#accordionBlock crm-group" data-open="1"[^>]*>\s*<button[^>]*>店舗情報管理#u')
        // los de mantenimiento siguen ocultos sin soporte ni IP de desarrollo
        ->and($html)->not->toContain('システム管理')
        ->and($html)->not->toContain('店舗新規登録')
        // ruta de la barra superior: módulo y página
        ->and($html)->toContain('<a href="/system/category0/">基本情報管理</a>');
});

it('UI moderna: legacy-popup sin rail ni barra, con wrapClass y body_class; moderno-simple sin menú del panel', function () {
    seedNucleo();
    $this->actingAs(Staff::find(1), 'admin');

    $popup = Illuminate\Support\Facades\Blade::render("@extends('layouts.legacy-popup')\n@section('wrapClass', 'customerDetail')\n@section('body_class', 'popup')\n@section('content')<p>hola</p>@endsection");
    expect($popup)->toContain('crm-app--popup')
        ->and($popup)->toContain('<div class="wrap customerDetail">')
        ->and($popup)->toContain('class="pageCategory popup"')
        ->and($popup)->toContain('/system/js/jquery-1.3.2.min.js')
        ->and($popup)->not->toContain('crm-rail')
        ->and($popup)->not->toContain('/system/css/');

    $simple = Illuminate\Support\Facades\Blade::render("@extends('layouts.moderno-simple')\n@section('title', 'サイネージ管理 - shop')\n@section('content')<x-ui.card title=\"一覧\"><p>hola</p></x-ui.card>@endsection");
    expect($simple)->toContain('data-ui="moderna"')
        ->and($simple)->toContain('<p class="crm-simple-title">サイネージ管理</p>')
        ->and($simple)->toContain('<h2 class="ui-card__title">一覧</h2>')
        ->and($simple)->toContain('表示テーマ')
        ->and($simple)->not->toContain('crm-rail')
        ->and($simple)->not->toContain('jquery-1.3.2') // sin @section('jquery') no carga jQuery
        ->and($simple)->not->toContain('/system/css/');
});

it('UI moderna: la vista puede pedir otro jQuery y las ショートカット salen en la barra superior con sus permisos', function () {
    seedNucleo();
    DB::table('tb_bookmark')->insert([
        ['cd' => 1, 'bookmark_name' => '店舗検索・一覧', 'url' => '/system/category0/shop/shop_list.php', 'bookmark_flg' => '1', 'user_rank' => 1],
    ]);
    $this->actingAs(Staff::find(1), 'admin');

    $html = Illuminate\Support\Facades\Blade::render("@extends('layouts.legacy')\n@section('menu', 'base')\n@section('jquery', 'jquery-1.11.2.min.js')\n@section('jquery_ui', 'jquery-ui-1.11.4.min.js')\n@section('content')<p>x</p>@endsection");
    expect($html)->toContain('/system/js/jquery-1.11.2.min.js')
        ->and($html)->toContain('/system/js/jquery-ui-1.11.4.min.js')
        ->and($html)->not->toContain('jquery-1.3.2.min.js')
        ->and($html)->toContain('<p class="crm-dd-head">ショートカット</p>')
        ->and($html)->toMatch('#<a class="crm-dd-item" href="[^"]*shop_list\.php">.*店舗検索・一覧</a>#u');
});

it('Iconos: cada módulo y cada icono que usan el shell y los componentes existen', function () {
    foreach (App\Services\Nucleo\LegacyUi::MODULE_ICONS as $icon) {
        expect(App\Support\Ui\Icons::svg($icon))->not->toBeNull();
    }
    $used = collect(File::allFiles(resource_path('views')))
        ->flatMap(fn ($f) => [...(preg_match_all("#Icons::svg\\('([a-z-]+)'#", $f->getContents(), $m) ? $m[1] : []),
            ...(preg_match_all('#<x-ui\.icon name="([a-z-]+)"#', $f->getContents(), $n) ? $n[1] : []),
            ...(preg_match_all('#\bicon="([a-z-]+)"#', $f->getContents(), $o) ? $o[1] : [])])
        ->unique()->values();
    expect($used->reject(fn ($name) => isset(App\Support\Ui\Icons::PATHS[$name]))->values()->all())->toBe([]);
});

it('UI moderna: el título de la barra superior escapa una sola vez (la sección ya llega escapada) y no deja pasar etiquetas', function () {
    seedNucleo();
    $this->actingAs(Staff::find(1), 'admin');
    $nombre = '<b>&"\'';

    // Como 部品一覧 de una encuesta con ese nombre: @section('title', …) escapa al guardar la sección
    $html = Illuminate\Support\Facades\Blade::render("@extends('layouts.legacy')\n@section('menu', 'base')\n@section('title', \$nombre . ' 部品一覧 - shop')\n@section('content')<p>x</p>@endsection", ['nombre' => $nombre]);
    expect($html)->toContain('<span aria-current="page">&lt;b&gt;&amp;&quot;&#039; 部品一覧</span>')
        ->and($html)->not->toContain('&amp;lt;b&amp;gt;')
        ->and($html)->toContain('<title>&lt;b&gt;&amp;&quot;&#039; 部品一覧 - shop</title>');

    // Una sección con HTML sin escapar tampoco llega como etiqueta a la barra
    $crudo = Illuminate\Support\Facades\Blade::render("@extends('layouts.legacy')\n@section('menu', 'base')\n@section('title'){!! '<img src=x onerror=alert(1)>顧客' !!}@endsection\n@section('content')<p>x</p>@endsection");
    expect($crudo)->toContain('<span aria-current="page">顧客</span>');

    $simple = Illuminate\Support\Facades\Blade::render("@extends('layouts.moderno-simple')\n@section('title', \$nombre . ' - shop')\n@section('content')<p>x</p>@endsection", ['nombre' => $nombre]);
    expect($simple)->toContain('<title>&lt;b&gt;&amp;&quot;&#039; - shop</title>')
        ->and($simple)->toContain('<p class="crm-simple-title">&lt;b&gt;&amp;&quot;&#039;</p>');
});
