<?php

use App\Http\Controllers\Admin\Promotions\PointTemplateController;
use App\Models\Promotions\MailmagMaster;
use App\Services\Promotions\UploadGuard;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

require_once __DIR__.'/../Nucleo/helpers.php';

/*
 * Fase de endurecimiento, Tarea A (Doc/qa/seguridad-promocion.md): rutas sin sesión, acceso entre tiendas (IDOR),
 * subidas y XSS de las pantallas de S3.
 */

/** Rutas de los archivos de promoción (routes/modulos y routes/legacy) tal como las carga routes/web.php */
function promocionRoutes(): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => str_starts_with((string) $route->getName(), 'admin.promocion.') || str_starts_with((string) $route->getName(), 'legacy.promocion.'))
        ->values()->all();
}

it('no responde 200 sin la sesión del personal en ninguna ruta de promoción', function () {
    $routes = promocionRoutes();
    expect(count($routes))->toBeGreaterThan(100);

    foreach ($routes as $route) {
        // Parámetros con un valor que cumpla su where (si no, 404 del enrutador y no se prueba nada)
        $uri = '/'.preg_replace_callback('/\{([^}?]+)\??\}/', fn ($m) => match ($m[1]) {
            'path' => 'tiny_mce/a.js',
            'type' => array_key_first(PointTemplateController::TYPES),
            default => '1',
        }, $route->uri());
        $method = in_array('GET', $route->methods(), true) ? 'get' : 'post';
        $status = $this->{$method}($uri)->getStatusCode();
        expect($status)->not->toBe(200, "$method $uri respondió 200 sin sesión")
            ->and(in_array($status, [302, 401, 403, 419], true))->toBeTrue("$method $uri respondió $status");
    }
});

/** Dos tiendas, master y el personal de la tienda 1 (sin filas de tb_kengen: todos los permisos, como el legacy) */
function dosTiendas(): void
{
    seedNucleo();
    DB::table('tb_shop')->insert(['cd' => 2, 'master_cd' => 1, 'kaishamei' => '支店', 'disp_flg' => '1']);
    DB::table('tb_staff')->insert(['cd' => 2, 'office_cd' => 1, 'shop_cd' => 1, 'login_id' => 'tienda1', 'login_pass' => 'secreto2', 'name' => '店長', 'disp_flg' => '1']);
    DB::table('tb_kengen_contents')->insert(collect([1005, 1006, 1007, 1008, 1009, 1037])
        ->map(fn ($cd) => ['cd' => $cd, 'hyouji_flg' => '1'])->all());
    DB::table('hatuban')->insert(['koumoku' => 'send_schedule', 'kazu' => 1]);
    $where = "WHERE cd IN (select cd from tb_customer where disp_flg = '1')";
    $mail = fn (int $cd, string $shop, string $status) => ['cd' => $cd, '店id' => $shop, '登録者' => $shop, 'タイトル' => 'T'.$cd, 'pc内容' => '本文',
        '配信日時' => '2026/12/01 09:30:00', '配信日' => '2026/12/01', '配信時間' => '09:30:00', '配信状況' => $status, 'type_flg' => '',
        '受付メールアドレス' => 'なし', '振分配信' => $where, '振分条件' => '', 'search_display' => '全員', '配信総数' => 1, '画像有無' => '0', 'disp_flg' => ''];
    DB::table('mailmag_master')->insert([$mail(10, '1', '1'), $mail(20, '2', '1'), $mail(21, '2', '2')]);
    DB::table('send_schedule')->insert(['cd' => 9, 'mag_cd' => 20, '配信時間' => '2026/12/01 09:30:00', 'flg' => '1', '店id' => '2']);
    DB::table('tb_mycoupon_master')->insert([
        ['cd' => 1, 'tb_shop_cd' => 1, 'title' => '本店用', 'limit_flg' => '1', 'disp_flg' => '1', 'hyouji_flg' => '1'],
        ['cd' => 3, 'tb_shop_cd' => 2, 'title' => '支店用', 'limit_flg' => '1', 'disp_flg' => '1', 'hyouji_flg' => '1'],
    ]);
    DB::table('tb_point_rules')->insert([
        ['cd' => 1, 'tb_shop_cd' => 2, 'type_flg' => '1', 'point_count' => 5, 'hyouji_flg' => '1'],
        ['cd' => 2, 'tb_shop_cd' => -1, 'type_flg' => '1', 'point_count' => 5, 'hyouji_flg' => '1'],
    ]);
    DB::table('tb_test_mail_address')->insert([
        ['cd' => 1, 'tb_shop_cd' => 1, 'name' => '本店', 'email' => 'a@example.com', 'rank' => 1, 'disp_flg' => '1'],
        ['cd' => 2, 'tb_shop_cd' => 2, 'name' => '支店', 'email' => 'b@example.com', 'rank' => 1, 'disp_flg' => '1'],
    ]);
    loginAs('tienda1', 'secreto2');
}

it('no deja al personal de una tienda abrir, editar, anular ni borrar envíos de otra', function () {
    dosTiendas();

    $this->get(route('admin.promocion.mail.edit', ['mailmagcd' => 20]))->assertRedirect(route('admin.promocion.mail.future'));
    $this->get(route('admin.promocion.mail.edit', ['mailmagcd' => 10]))->assertOk();
    $this->post(route('admin.promocion.mail.cancel'), ['mailmagcd' => 20, 'dele' => 1])->assertOk();
    expect(DB::table('mailmag_master')->where('cd', 20)->exists())->toBeTrue()
        ->and(DB::table('send_schedule')->where('mag_cd', 20)->exists())->toBeTrue();

    $this->get(route('admin.promocion.mail.show', ['mailmagcd' => 21]))->assertNotFound();
    $this->get(route('admin.promocion.mail.recipients', ['mailmagcd' => 21, 'csvFlg' => 1]))->assertSee('不正アクセス');
    $this->withSession(['customer_search.abc' => ['raw' => "WHERE disp_flg = '1'", 'display' => []]])
        ->get(route('admin.promocion.mail.create', ['mailmagcd' => 21, 'search_uniqid' => 'abc']))->assertNotFound();
    $this->post('/system/category3/inc/ajax_mail_delete.php', ['dataCd' => '21,10'])->assertOk();
    expect(DB::table('mailmag_master')->where('cd', 21)->value('disp_flg'))->toBe('')
        ->and(DB::table('mailmag_master')->where('cd', 10)->value('disp_flg'))->toBe('9');
    $this->post('/system/category3/inc/ajax_change_status.php', ['cd' => '20', 'st' => '停止'])->assertOk();
    expect(DB::table('mailmag_master')->where('cd', 20)->value('disp_flg'))->toBe('');
});

it('no deja guardar cupones, reglas de puntos ni direcciones de prueba de otra tienda', function () {
    dosTiendas();

    $this->post(route('admin.promocion.coupons.edit'), ['act' => 'up', 'cd' => 3, 'tb_shop_cd' => 2, 'title' => '乗っ取り', 'limit_flg' => '1'])
        ->assertRedirect(route('admin.promocion.coupons.index'));
    expect(DB::table('tb_mycoupon_master')->where('cd', 3)->value('title'))->toBe('支店用');
    // Alta con la tienda de otro: se guarda en la suya
    $this->post(route('admin.promocion.coupons.create'), ['act' => 'up', 'tb_shop_cd' => 2, 'title' => '新規', 'limit_flg' => '1'])->assertRedirect();
    expect(DB::table('tb_mycoupon_master')->where('title', '新規')->value('tb_shop_cd'))->toBe(1);

    $this->post(route('admin.promocion.points.rules.destroy'), ['cd' => 1]);
    expect(DB::table('tb_point_rules')->where('cd', 1)->exists())->toBeTrue();
    $this->get(route('admin.promocion.points.rules.edit', ['cd' => 1]))->assertRedirect('/system/category3/index.php');
    $this->get(route('admin.promocion.points.rules.edit', ['cd' => 2]))->assertOk();

    $this->post('/system/category3/mail_mag/test_mail_address_register.php', ['act' => 'up', 'cd' => 2, 'tb_shop_cd' => 2, 'name' => 'x', 'email' => 'x@example.com']);
    expect(DB::table('tb_test_mail_address')->where('cd', 2)->value('email'))->toBe('b@example.com');
    $this->post('/system/category3/mail_mag/ajax_test_mail_address_new.php', ['shop_cd' => 2])->assertDontSee('b@example.com');
});

it('solo acepta imágenes reales (y SWF en 新着情報) de hasta 10 MB', function () {
    $png = UploadedFile::fake()->image('a.png', 10, 10);
    $html = UploadedFile::fake()->createWithContent('a.jpg', '<html><script>alert(1)</script></html>');
    $swf = UploadedFile::fake()->createWithContent('a.swf', 'FWS'.str_repeat("\0", 20));
    $big = UploadedFile::fake()->image('b.jpg', 10, 10)->size(11 * 1024);

    expect(UploadGuard::allows($png))->toBeTrue()
        ->and(UploadGuard::allows($html))->toBeFalse()
        ->and(UploadGuard::allows($swf))->toBeFalse()
        ->and(UploadGuard::allows($swf, allowSwf: true))->toBeTrue()
        ->and(UploadGuard::allows($big))->toBeFalse()
        ->and(UploadGuard::allows(null))->toBeFalse();
});

it('escapa la hora de フォロー que llega del formulario en la pantalla de registro', function () {
    seedNucleo();
    $mail = new MailmagMaster(['cd' => 1, 'タイトル' => 'T', 'pc内容' => '本文', '店id' => '1', '登録者' => '1', 'type_flg' => 'follow']);

    $html = view('admin.promocion.inc.mail_send_frm', [
        'mailType' => 'follow', 'menu' => 'follow', 'toolName' => 'メール', 'activeAc' => 'ac1', 'isMaster' => true,
        'shops' => collect(), 'staffShopCd' => 1, 'senderTitle' => '登録者', 'routes' => [], 'mail' => $mail,
        'in' => ['step2_jikan' => '<script>alert(1)</script>', 'step2_fun' => '00'], 'imageUrl' => null, 'shopNames' => [],
    ])->render();

    expect($html)->not->toContain('<script>alert(1)</script>')->toContain('&lt;script&gt;');
});
