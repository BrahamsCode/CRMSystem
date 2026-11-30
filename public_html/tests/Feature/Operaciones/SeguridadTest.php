<?php

use App\Models\Operaciones\Information;
use App\Services\Operaciones\ImageLimit;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

require_once __DIR__.'/helpers.php';

// Fase de endurecimiento, tarea A (Doc/qa/seguridad-operaciones.md): autenticación, acceso entre tiendas,
// permisos de cKengen, XSS en el JS de los turnos y subidas.

/** Grupo de staff con permisos de スタッフ管理 (1024) recortados: [閲覧, 新規, 修正, 削除] */
function staffWithKengen(int $cd, array $flags, int $group = 7): void
{
    DB::table('tb_staff_group')->insert(['cd' => $group, 'name' => "制限{$group}", 'rank' => 1, 'disp_flg' => '1']);
    DB::table('tb_kengen')->insert([
        'cd' => $group, 'tb_staff_group_cd' => $group, 'tb_kengen_contents_cd' => 1024,
        'etsuran_flg' => $flags[0], 'shinki_flg' => $flags[1], 'shusei_flg' => $flags[2], 'sakujo_flg' => $flags[3],
    ]);
    staffUser($cd, ['tb_staff_group_cd' => $group]);
}

/** PNG con solo la cabecera (IHDR): getimagesize lee las dimensiones sin que haya píxeles */
function pngHeader(int $width, int $height): string
{
    $ihdr = pack('NNCCCCC', $width, $height, 8, 6, 0, 0, 0);

    return "\x89PNG\r\n\x1a\n".pack('N', 13).'IHDR'.$ihdr.pack('N', crc32('IHDR'.$ihdr));
}

it('sin sesión ninguna ruta del panel de S5 responde 200: todas llevan al login', function () {
    $routes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($r) => str_starts_with((string) $r->getName(), 'admin.operaciones.') || str_starts_with((string) $r->getName(), 'legacy.operaciones.'));
    expect($routes->count())->toBeGreaterThan(40);

    foreach ($routes as $route) {
        $uri = preg_replace(['/\{screen\}/', '/\{[a-z_]+\??\}/i'], ['monthly', '1'], $route->uri());
        $method = collect($route->methods())->reject(fn ($m) => $m === 'HEAD')->first();
        $response = $this->call($method, '/'.$uri);

        expect($response->getStatusCode())->toBe(302, "{$method} /{$uri}")
            ->and($response->headers->get('Location'))->toEndWith('/system/login.php');
    }
});

it('インフォメーション管理: quien no es master no edita, borra ni abre los de otra tienda ni los de 全店舗', function () {
    seedOperaciones();
    DB::table('tb_shop')->insert(['cd' => 2, 'kaishamei' => '支店', 'disp_flg' => '1']);
    staffUser();
    $all = Information::create(['comment' => '全店舗あて', 'disp_flg' => '1']);
    $other = Information::create(['shop_cd' => 2, 'comment' => '支店あて', 'disp_flg' => '1']);
    $own = Information::create(['shop_cd' => 1, 'comment' => '本店あて', 'disp_flg' => '1']);
    loginAs('u2', 'p');

    // 修正 de una ajena: el formulario sale vacío (como sin cd)
    $this->get("/admin/operaciones/information?cd={$other->cd}")->assertOk()->assertDontSee('支店あて');
    $this->get("/admin/operaciones/information?cd={$all->cd}")->assertOk()
        ->assertSee('id="form1" class="form" action="'.route('admin.operaciones.information.store').'"', false);

    $this->put("/admin/operaciones/information/{$other->cd}", ['comment' => '改ざん'])->assertNotFound();
    $this->put("/admin/operaciones/information/{$all->cd}", ['comment' => '改ざん'])->assertNotFound();
    $this->delete("/admin/operaciones/information/{$other->cd}")->assertRedirect('/admin/operaciones/information');
    $this->delete("/admin/operaciones/information/{$all->cd}");
    expect($other->fresh()->comment)->toBe('支店あて')->and($other->fresh()->disp_flg)->toBe('1')
        ->and($all->fresh()->comment)->toBe('全店舗あて')->and($all->fresh()->disp_flg)->toBe('1');

    // Los suyos sí; y la tienda es siempre la suya aunque el formulario mande otra o 全店舗
    $this->put("/admin/operaciones/information/{$own->cd}", ['shop_cd' => '2', 'comment' => '変更'])->assertRedirect();
    expect($own->fresh()->comment)->toBe('変更')->and($own->fresh()->shop_cd)->toBe(1);
    $this->post('/admin/operaciones/information', ['shop_cd' => '', 'comment' => '新規']);
    expect(Information::where('comment', '新規')->value('shop_cd'))->toBe(1);
});

it('インフォメーション管理: el master sigue editando cualquiera y eligiendo 全店舗', function () {
    seedOperaciones();
    $info = Information::create(['shop_cd' => 1, 'comment' => '本店あて', 'disp_flg' => '1']);
    loginAs('master', 'secreto1');

    $this->get("/admin/operaciones/information?cd={$info->cd}")->assertOk()->assertSee('本店あて');
    $this->put("/admin/operaciones/information/{$info->cd}", ['shop_cd' => '', 'comment' => '全店舗へ']);
    expect($info->fresh()->shop_cd)->toBeNull()->and($info->fresh()->comment)->toBe('全店舗へ');
});

it('スタッフ登録情報 pide 閲覧 (1024/1), como el botón 詳細 del legacy', function () {
    seedOperaciones();
    staffWithKengen(3, ['0', '1', '1', '1']);
    loginAs('u3', 'p');

    $this->get('/admin/operaciones/staff/1')->assertForbidden();
    $this->get('/admin/operaciones/staff')->assertOk()->assertDontSee('value="詳細"', false);
});

it('el 完了 de スタッフ登録 (muestra la ログインパスワード) pide 新規 o 修正 de スタッフ管理', function () {
    seedOperaciones();
    staffUser(4, ['login_pass' => 'himitsu99']);
    staffWithKengen(3, ['1', '0', '0', '0']);
    loginAs('u3', 'p');

    $this->get('/admin/operaciones/staff/4/complete')->assertForbidden();
    $this->post('/admin/operaciones/staff/photo', ['userfile' => UploadedFile::fake()->image('a.png', 10, 10)])->assertForbidden();

    // Con 修正 (y sin 新規) sí: es la pantalla que sigue a guardar
    staffWithKengen(6, ['1', '0', '1', '0'], 8);
    loginAs('u6', 'p');
    $this->get('/admin/operaciones/staff/4/complete')->assertOk()->assertSee('himitsu99');
});

it('日別シフト管理: quien no es master no guarda turnos en otra tienda cambiando shop_cd', function () {
    seedOperaciones();
    DB::table('tb_shop')->insert(['cd' => 2, 'kaishamei' => '支店', 'disp_flg' => '1']);
    DB::table('tb_staff')->insert(['cd' => 20, 'shop_cd' => 2, 'name' => '田中', 'disp_flg' => '1']);
    staffUser(5);
    loginAs('u5', 'p');

    $start = mktime(10, 0, 0, 3, 5, 2026);
    $this->post('/admin/operaciones/shifts/day', ['shop_cd' => '2', 'd' => '20260305', 'sch' => ["20_{$start}_".($start + 3600).'__']])
        ->assertRedirect('/admin/operaciones/shifts/day?shop_cd=1&d=20260305');
    // Ni en la tienda 2 ni el empleado ajeno colgado de la suya
    expect(DB::table('tb_staff_shift')->where('shop_cd', 2)->count())->toBe(0)
        ->and(DB::table('tb_staff_shift')->where('staff_cd', 20)->count())->toBe(0);
});

it('勤怠管理: quien no es master no ficha a un empleado de otra tienda cambiando shop', function () {
    seedOperaciones();
    DB::table('tb_base_system_child')->insert(['cd' => 51, 'tb_base_system_cd' => 5, 'system_name' => '勤怠管理', 'system_flg' => '1', 'rank' => 2]);
    DB::table('tb_shop')->insert(['cd' => 2, 'kaishamei' => '支店', 'disp_flg' => '1']);
    DB::table('tb_staff')->insert(['cd' => 20, 'shop_cd' => 2, 'name' => '田中', 'disp_flg' => '1']);
    staffUser(5);
    loginAs('u5', 'p');

    $this->post('/admin/operaciones/kintai', [
        'shop' => '2', 'yy' => '2026', 'mm' => '03', 'dd' => '05', 'user' => '20', 'status' => '通常',
        'shukkin_h' => '10', 'shukkin_m' => '00',
    ])->assertOk()->assertSee('・「スタッフ名」を選択してください。<br />', false);
    expect(DB::table('kintai_tb_hiduke')->count())->toBe(0);

    $this->get('/admin/operaciones/kintai?shop=2&yy=2026&mm=03&dd=05')->assertOk()->assertDontSee('田中');
});

it('シフト区分: el nombre llega escapado al JS que lo pinta con .html()', function () {
    seedOperaciones();
    DB::table('tb_staff_shift_kind')->insert(['cd' => 3, 'name' => '<img src=x onerror=alert(1)>', 'color' => '#f00', 'rank' => 1, 'disp_flg' => '1']);
    loginAs('master', 'secreto1');

    foreach (['/admin/operaciones/shifts/day?shop_cd=1', '/admin/operaciones/shifts/month?shop_cd=1'] as $url) {
        $this->get($url)->assertOk()
            ->assertSee('var staffKindAry = {"3":"&lt;img src=x onerror=alert(1)&gt;"}', false)
            ->assertDontSee('<img src=x onerror', false);
    }
});

it('subidas: una imagen con dimensiones enormes se rechaza sin decodificarla', function () {
    $ok = UploadedFile::fake()->image('ok.png', 400, 300); // en variable: el temporal se borra al soltar el objeto
    expect(ImageLimit::fits($ok->getRealPath()))->toBeTrue();

    $bomb = UploadedFile::fake()->createWithContent('bomba.png', pngHeader(30000, 30000));
    expect(ImageLimit::fits($bomb->getRealPath()))->toBeFalse();

    seedOperaciones();
    loginAs('master', 'secreto1');
    $this->post('/admin/operaciones/staff/photo', ['userfile' => $bomb])->assertOk()->assertSee('error');
});

// ── 勤怠一覧 (W1/W2 de S2), arreglado por S5: Doc/qa/revision-cruzada-clientes.md #2-#4 ──

/** Tiendas 1 y 2, un empleado no master de la tienda 1 (u5) y uno de la tienda 2 (cd 20) con 勤怠 del 10/2/2026 */
function seguridadWorking(): void
{
    seedOperaciones();
    DB::table('tb_base_system_child')->insert(['cd' => 51, 'tb_base_system_cd' => 5, 'system_name' => '勤怠管理', 'system_flg' => '1', 'rank' => 2]);
    DB::table('tb_shop')->insert(['cd' => 2, 'master_cd' => 1, 'kaishamei' => '支店', 'disp_flg' => '1']);
    staffUser(5, ['shop_cd' => 1, 'name' => '本店さん']);
    DB::table('tb_staff')->insert(['cd' => 20, 'shop_cd' => 2, 'id' => 'S020', 'name' => '支店の田中', 'disp_flg' => '1', 'touroku_date' => '2026-01-01 00:00:00']);
    $at = fn (int $h) => (string) \Carbon\CarbonImmutable::create(2026, 2, 10, $h, 0, 0, 'Asia/Tokyo')->getTimestamp();
    DB::table('tb_work_time')->insert(['cd' => 1, 'shop_cd' => 2, 'staff_cd' => 20, 'syukkinbi' => \App\Services\Operaciones\LegacyMonth::of(2026, 2)->epoch(),
        'syukkin_time_10' => $at(9), 'taikin_time_10' => $at(18), 'syukkin_flg_10' => '出勤', 'syukkin_kubun_10' => '退社']);
}

function seguridadWorkingCsv($test, array $query): string
{
    return mb_convert_encoding($test->get('/admin/operaciones/working/csv?'.http_build_query($query))->streamedContent(), 'UTF-8', 'SJIS-win');
}

it('勤怠一覧: quien no es master solo ve la lista del día de su tienda, aunque pida otra (#2)', function () {
    seguridadWorking();
    loginAs('u5', 'p');

    foreach (['day', 'day2', 'ng'] as $screen) {
        $this->get("/admin/operaciones/working/{$screen}?shop_cd=2&dd=2026/2/10")->assertOk()
            ->assertDontSee('支店の田中')->assertSee('本店さん');
    }
});

it('勤怠 CSV: quien no es master solo descarga su tienda, también sin shop_cd (#3)', function () {
    seguridadWorking();
    loginAs('u5', 'p');

    foreach ([['shop_cd' => '2', 'dd' => '2026/2/10'], ['dd' => '2026/2/10']] as $query) {
        expect(seguridadWorkingCsv($this, $query))->not->toContain('支店の田中')->toContain('本店さん')->toStartWith('本店');
    }
});

it('勤怠情報 y 出勤区分: quien no es master no cambia las horas de un empleado de otra tienda (#4)', function () {
    seguridadWorking();
    loginAs('u5', 'p');
    $before = DB::table('tb_work_time')->where('cd', 1)->first();

    $this->post('/admin/operaciones/working/update?dd=2026/2/10&scd=20&sh=12&sm=00&th=13&tm=00&sf=出勤&sk=退社')->assertOk();
    $this->post('/system/category5/working/change_syukkin.php', ['nengappi' => '2026/2/10', 'staff_cd' => '20', 'syukkin_flg' => '遅刻'])
        ->assertExactJson(['shukkin_flg' => '', 'shukkin_kubun' => '']);

    $after = DB::table('tb_work_time')->where('cd', 1)->first();
    expect($after->syukkin_time_10)->toBe($before->syukkin_time_10)->and($after->syukkin_flg_10)->toBe('出勤');
});

it('勤怠一覧: el master sigue viendo, descargando y editando cualquier tienda', function () {
    seguridadWorking();
    loginAs('master', 'secreto1');

    $this->get('/admin/operaciones/working/day?shop_cd=2&dd=2026/2/10')->assertOk()->assertSee('支店の田中');
    expect(seguridadWorkingCsv($this, ['dd' => '2026/2/10']))->toContain('支店の田中')->toContain('本店さん');

    $this->post('/system/category5/working/change_syukkin.php', ['nengappi' => '2026/2/10', 'staff_cd' => '20', 'syukkin_flg' => '遅刻'])
        ->assertJson(['shukkin_flg' => '遅刻']);
});

// ── Revisión cruzada de S4 (Doc/qa/revision-cruzada-operaciones.md), altos ──

it('スタッフ検索: login_pass y rank_pass no son condición; solo los campos de 検索項目設定 (#1)', function () {
    seedOperaciones();
    staffUser(2);
    staffUser(3, ['login_id' => 'tencho', 'login_pass' => 'secreto9', 'rank_pass' => 'rango7', 'name' => '店長']);
    DB::table('tb_koumoku')->insert([
        ['cd' => 47, 'tb_name' => 'tb_staff', 'tb_koumoku' => 'name', 'tb_koumoku_name' => '名前', 'mail_mag_select' => '1', 'koumoku_select' => ''],
        // Aunque alguien marque la contraseña como campo de búsqueda, no se usa
        ['cd' => 90, 'tb_name' => 'tb_staff', 'tb_koumoku' => 'login_pass', 'tb_koumoku_name' => 'パスワード', 'mail_mag_select' => '1', 'koumoku_select' => ''],
    ]);
    loginAs('u2', 'p');

    $count = function (array $search) {
        $this->post('/admin/operaciones/staff/search', ['search_staff' => '1'] + $search);
        preg_match('/(\d+)<\/span>件見つかりました/u', $this->get('/admin/operaciones/staff?act=up')->getContent(), $m);

        return $m[1] ?? '0';
    };

    // El oráculo: con la clave buena o con una cualquiera, el mismo resultado (la condición no se aplica)
    $oracle = fn (string $field, string $fragment) => $count(['name' => '店長', 'name_type' => 'xxx', $field => $fragment, $field.'_type' => 'xxx']);
    expect($oracle('login_pass', 'secreto'))->toBe($oracle('login_pass', 'zzz'))
        ->and($oracle('rank_pass', 'rango'))->toBe($oracle('rank_pass', 'zzz'))
        // Un campo que no está marcado para 検索 (login_id) tampoco
        ->and($count(['login_id' => 'tencho', 'login_id_type' => 'xxx']))->toBe($count(['login_id' => 'nadie', 'login_id_type' => 'xxx']))
        // Los campos marcados siguen buscando
        ->and($count(['name' => '店長', 'name_type' => 'xxx']))->toBe('1')
        ->and($count(['name' => 'nadie', 'name_type' => 'xxx']))->toBe('0');

    // Una condición vieja guardada en la sesión con login_pass se ignora
    $conditions = [['type' => 'like', 'column' => 'login_pass', 'value' => 'zzz']];
    expect(app(\App\Services\Operaciones\StaffSearch::class)->query($conditions)->where('cd', 3)->exists())->toBeTrue();
});

it('シフト: add.shift.js no arma el hidden del turno concatenando el comentario (#2, XSS guardado)', function () {
    $js = file_get_contents(public_path('legacy/system/category5/schedule/js/add.shift.js'));

    // El comentario viaja en setVal: antes iba dentro de value='…' y un ' cerraba el atributo
    expect($js)->not->toContain("value='\" + setVal")
        ->toContain('.val(setVal)');
});

// ── Revisión cruzada de S4, bajos del panel (#10-#13) ──

it('スタッフ削除: ni la cuenta master (aunque no sea cd 1) ni uno mismo (#10)', function () {
    seedOperaciones();
    DB::table('tb_staff')->where('cd', 1)->update(['login_id' => 'admin1']);
    staffUser(7, ['login_id' => 'master', 'login_pass' => 'p']); // la cuenta master con otro cd
    staffUser(2);
    staffUser(3, ['login_id' => 'u3']);
    loginAs('u2', 'p');

    $this->delete('/admin/operaciones/staff/7')->assertForbidden();
    $this->delete('/admin/operaciones/staff/2')->assertForbidden();
    $this->delete('/admin/operaciones/staff/3')->assertRedirect('/admin/operaciones/staff');
    expect(DB::table('tb_staff')->whereIn('cd', [2, 7])->pluck('disp_flg')->unique()->all())->toBe(['1'])
        ->and(DB::table('tb_staff')->where('cd', 3)->value('disp_flg'))->toBe('9');
});

it('スタッフ修正: quien no es master solo edita a los de su tienda y nunca la cuenta master (#11)', function () {
    seedOperaciones();
    DB::table('tb_shop')->insert(['cd' => 2, 'master_cd' => 1, 'kaishamei' => '支店', 'disp_flg' => '1']);
    staffUser(2);
    staffUser(3, ['login_id' => 'u3']);
    DB::table('tb_staff')->insert(['cd' => 20, 'shop_cd' => 2, 'id' => 'S020', 'login_id' => 'otra', 'login_pass' => 'clave20', 'name' => '支店の人', 'disp_flg' => '1']);
    loginAs('u2', 'p');

    $this->get('/admin/operaciones/staff/20/edit')->assertNotFound();
    $this->get('/admin/operaciones/staff/1/edit')->assertNotFound(); // master (cd 1, tienda 1)
    $this->get('/admin/operaciones/staff/20/complete')->assertNotFound(); // el 完了 enseña la clave
    $this->post('/admin/operaciones/staff/store', ['act' => 'up', 'cd' => '20', 'name' => '乗っ取り', 'login_pass' => 'nueva1'])->assertNotFound();
    expect(DB::table('tb_staff')->where('cd', 20)->first())->shop_cd->toBe(2)->login_pass->toBe('clave20');

    $this->get('/admin/operaciones/staff/3/edit')->assertOk();
});

it('スタッフ一覧: kensu con tope de 200 (#12) y la foto temporal pide el permiso de la subida (#13)', function () {
    seedOperaciones();
    staffWithKengen(3, ['1', '0', '0', '0']);
    loginAs('u3', 'p');

    $this->get('/admin/operaciones/staff?act=up&kensu=10000000')->assertOk()
        ->assertSee('name="kensu" value="200"', false);
    $this->get('/admin/operaciones/staff/photo/1700000000000123')->assertForbidden();
});
