<?php

use App\Models\Mypage\Recommendation;
use App\Models\Mypage\Recruit;
use App\Models\Mypage\RecruitCategory;
use App\Models\Senalizacion\SignageWebContent;
use App\Models\Senalizacion\SignageWebContentCategory;
use App\Models\Senalizacion\SignageWebMovieContent;
use App\Models\Senalizacion\SignageWebMovieContentCategory;
use App\Models\Senalizacion\SignageWebPackage;
use App\Models\Senalizacion\SignageWebTerminal;
use App\Models\Terminales\FelicaCard;
use App\Models\Terminales\PaperCard;
use App\Models\Terminales\SignageDisplay;
use App\Models\Terminales\SignageMaterial;
use App\Models\Terminales\SignageProgram;
use App\Services\Mypage\AppImageScreen;
use App\Services\Nucleo\Hatuban;
use Database\Seeders\Aleatorio\ContenidoAleatorioSeeder;
use Database\Seeders\Demo\ContenidoDemoSeeder;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/../Senalizacion/helpers.php';
require_once __DIR__.'/helpers.php';

/*
 * Recorrido de S4 con datos aleatorios (Doc/planificacion/fase-pruebas-aleatorias.md, Tarea B): todas las rutas GET
 * de contenido, terminales y reproductores como master, 店長 de otra tienda y staff limitado, más los POST
 * principales con datos aleatorios válidos e inválidos. Criterio: ningún 500, nada en el log de error, y 403 donde
 * el legacy no deja entrar. La semilla sale en el mensaje del fallo; CRM_SEED=<n> la repite.
 */

const RECORRIDO_S4_PREFIJOS = [
    'admin.mypage.', 'admin.terminales.', 'admin.senalizacion.',
    'legacy.mypage.', 'legacy.terminales.', 'legacy.senalizacion.', 'publico.senalizacion.',
];

beforeEach(function () {
    Http::fake();   // nada externo (push de オススメ, g-api)
    Storage::fake('public');
    snSignageDatabase();

    // Base del legacy + DemoSeeder del núcleo + NucleoAleatorioSeeder (S1); encima, la demo y los aleatorios de S4
    $this->seedS4 = seedNucleoAleatorio();
    $this->seed(ContenidoDemoSeeder::class);

    // Socios y no socios (S2 no se siembra aquí): los leen ガチャリン, ICカード y los accesos de ペーパーサイネージ
    $tiendas = DB::table('tb_shop')->orderBy('cd')->pluck('cd')->all();
    $customers = [];
    for ($n = 1; $n <= 60; $n++) {
        $customers[] = [
            'cd' => 90000 + $n, 'id' => sprintf('QA%05d', $n), 'name' => "顧客{$n}", 'tb_shop_cd' => $tiendas[$n % count($tiendas)],
            'touroku_kubun' => $n % 6 === 0 ? '1' : '2', 'disp_flg' => $n % 10 === 0 ? '9' : '1',
            'kojin_sex' => ['男性', '女性', '', null][$n % 4], 'felica_no' => '',
        ];
    }
    DB::table('tb_customer')->insert($customers);

    // Staff fijo del recorrido (cKengen): 店長 de otra tienda con todo lo de S4; limitado solo con オススメ 閲覧
    $hatuban = app(Hatuban::class);
    $otra = DB::table('tb_shop')->where('disp_flg', '1')->where('cd', '!=', 1)->orderBy('cd')->value('cd') ?? 1;
    $grupos = ['tencho' => $hatuban->next('tb_staff_group'), 'limitado' => $hatuban->next('tb_staff_group')];
    DB::table('tb_staff_group')->insert([
        ['cd' => $grupos['tencho'], 'name' => 'QA-contenido 店長', 'disp_flg' => '1'],
        ['cd' => $grupos['limitado'], 'name' => 'QA-contenido 閲覧', 'disp_flg' => '1'],
    ]);
    $permiso = fn (int $grupo, int $contents, string $todo) => [
        'cd' => $hatuban->next('tb_kengen'), 'tb_staff_group_cd' => $grupo, 'tb_kengen_contents_cd' => $contents,
        'etsuran_flg' => '1', 'shinki_flg' => $todo, 'shusei_flg' => $todo, 'sakujo_flg' => $todo,
    ];
    DB::table('tb_kengen')->insert([
        $permiso($grupos['tencho'], 1016, '1'), $permiso($grupos['tencho'], 1023, '1'), $permiso($grupos['tencho'], 1035, '1'),
        $permiso($grupos['limitado'], 1016, '0'),
    ]);
    foreach (['tencho' => 'tencho12', 'limitado' => 'limit123'] as $login => $clave) {
        DB::table('tb_staff')->insert([
            'cd' => $hatuban->next('tb_staff'), 'office_cd' => 1, 'shop_cd' => $otra, 'login_id' => $login, 'login_pass' => $clave,
            'name' => 'QA-contenido', 'disp_flg' => '1', 'tb_staff_group_cd' => $grupos[$login],
        ]);
    }
    app()->forgetInstance(\App\Services\Nucleo\Kengen::class);

    $this->seed(ContenidoAleatorioSeeder::class);

    $this->errores = [];
    Event::listen(MessageLogged::class, function (MessageLogged $e) {
        if (in_array($e->level, ['error', 'critical', 'alert', 'emergency'], true)) {
            $this->errores[] = $e->level.': '.mb_substr($e->message, 0, 300);
        }
    });
});

/** Rutas GET de S4 (contenido, terminales y reproductores) */
function recorridoS4RutasGet(): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RoutingRoute $r) => in_array('GET', $r->methods(), true)
            && collect(RECORRIDO_S4_PREFIJOS)->contains(fn ($p) => str_starts_with((string) $r->getName(), $p)))
        ->values()->all();
}

/** URLs a visitar de una ruta: parámetros con registros reales de los datos sembrados y variantes de lista */
function recorridoS4Urls(RoutingRoute $route): array
{
    $activo = fn (string $model) => $model::query()->orderBy('cd')->value('cd') ?? 1;
    $program = SignageProgram::query()->where('disp_conf', SignageProgram::CONF_FILES)->orderBy('cd')->first();
    $display = SignageDisplay::query()->where('tb_c7_movie_program_cds', '!=', '')->orderBy('cd')->first();
    $terminal = SignageWebTerminal::query()->orderBy('cd')->value('cd');
    $content = SignageWebContent::query()->orderBy('cd')->first();
    $porKind = [
        'image' => ['categoryCd' => SignageWebContentCategory::query()->min('cd'), 'cd' => $content?->cd],
        'video' => ['categoryCd' => SignageWebMovieContentCategory::query()->min('cd'), 'cd' => SignageWebMovieContent::query()->min('cd')],
    ];
    $base = [
        'packagesCd' => SignageWebPackage::query()->min('cd'),
        'file' => ($program?->cd ?? 1).'.xml',
        'path' => (string) ($content?->img_path ?: 'x.jpg'),
    ];
    $byName = [
        'admin.mypage.recruits.' => Recruit::class,
        'admin.terminales.signage-displays.' => SignageDisplay::class,
        'admin.terminales.signage-materials.' => SignageMaterial::class,
        'admin.terminales.signage-programs.' => SignageProgram::class,
    ];

    $urls = [];
    $kinds = str_contains($route->uri(), '{kind}') ? ['image', 'video'] : [null];
    $sections = str_contains($route->uri(), '{section}') ? AppImageScreen::SECTIONS : [null];
    foreach ($kinds as $kind) {
        foreach ($sections as $section) {
            $valores = $base + ['kind' => $kind, 'section' => $section] + ($kind ? $porKind[$kind] : []);
            foreach ($byName as $prefijo => $model) {
                if (str_starts_with((string) $route->getName(), $prefijo)) {
                    $valores['cd'] = $activo($model);
                }
            }
            $urls[] = '/'.ltrim(preg_replace_callback('/\{(\w+)\??\}/', fn ($m) => (string) ($valores[$m[1]] ?? '1'), $route->uri()), '/');
        }
    }

    $name = (string) $route->getName();
    $query = match (true) {
        str_starts_with($name, 'publico.senalizacion.player'), str_starts_with($name, 'publico.senalizacion.') && str_contains($route->uri(), 'digitalsignage')
            => ['', '?shop_cd='.($display?->tb_shop_cd ?? 1).'&display_cd='.($display?->cd ?? 1).'&cd=1&kaiin_cd=1&terminal_id=x'],
        str_starts_with($name, 'publico.senalizacion.signage.view') => ['', "?cd={$terminal}", '?cd=999999'],
        str_ends_with($name, '.index') || str_ends_with($name, '.edit') && ! str_contains($route->uri(), '{cd}')
            => ['', '?page=2', '?page=999', '?kensu=50', '?shop_cd=2'],
        $name === 'admin.terminales.paper-cards.aggregate' => ['', '?cd='.(PaperCard::query()->min('cd') ?? 1), '?cd=999999'],
        $name === 'admin.terminales.paper-cards.csv' => ['', '?cd='.(PaperCard::query()->min('cd') ?? 1)],
        default => [''],
    };

    return collect($urls)->crossJoin($query)->map(fn ($p) => $p[0].$p[1])->all();
}

/** Visita todas las GET y devuelve [url => status] */
function recorridoS4Visitar(): array
{
    $resultado = [];
    foreach (recorridoS4RutasGet() as $route) {
        foreach (recorridoS4Urls($route) as $url) {
            $resultado[$url] = ['status' => test()->get($url)->getStatusCode(), 'name' => (string) $route->getName()];
        }
    }

    return $resultado;
}

it('recorre todas las GET de S4 como master con los datos aleatorios: ningún 500 ni 403, nada en el log', function () {
    loginAs('master', 'secreto1');
    $visitas = recorridoS4Visitar();

    $malas = collect($visitas)->filter(fn ($v) => $v['status'] >= 500 || $v['status'] === 403)
        ->map(fn ($v, $url) => "{$v['status']} {$url}")->values()->all();

    expect(count($visitas))->toBeGreaterThan(100)
        ->and($malas)->toBe([], "semilla {$this->seedS4}")
        ->and($this->errores)->toBe([], "semilla {$this->seedS4}");
});

it('店長 de otra tienda: entra a マイページ y 端末管理, signage/ le da 403 (solo master), sin 500', function () {
    loginAs('tencho', 'tencho12');
    $visitas = recorridoS4Visitar();

    $fallos = [];
    foreach ($visitas as $url => $v) {
        $soloMaster = str_starts_with($v['name'], 'admin.senalizacion.') || str_starts_with($v['name'], 'legacy.senalizacion.');
        if ($v['status'] >= 500 || ($soloMaster && $v['status'] !== 403) || (! $soloMaster && $v['status'] === 403)) {
            $fallos[] = "{$v['status']} {$url}";
        }
    }

    expect($fallos)->toBe([], "semilla {$this->seedS4}")
        ->and($this->errores)->toBe([], "semilla {$this->seedS4}");
});

it('staff limitado (solo オススメ 閲覧): 403 en 求人, マイコレ y signage/, entra a オススメ y 端末管理, sin 500', function () {
    loginAs('limitado', 'limit123');
    $visitas = recorridoS4Visitar();

    $fallos = [];
    foreach ($visitas as $url => $v) {
        $n = $v['name'];
        $prohibida = str_starts_with($n, 'admin.mypage.recruit') || str_starts_with($n, 'admin.mypage.app-images')
            || str_starts_with($n, 'admin.senalizacion.') || str_starts_with($n, 'legacy.senalizacion.');
        $libre = str_starts_with($n, 'publico.') || str_starts_with($n, 'admin.terminales.') || str_starts_with($n, 'legacy.terminales.')
            || $n === 'admin.mypage.recommendations.index';
        if ($v['status'] >= 500 || ($prohibida && $v['status'] !== 403) || ($libre && $v['status'] === 403)) {
            $fallos[] = "{$v['status']} {$n} {$url}";
        }
    }

    expect($fallos)->toBe([], "semilla {$this->seedS4}")
        ->and($this->errores)->toBe([], "semilla {$this->seedS4}");
});

it('POST principales de マイページ con datos aleatorios válidos e inválidos: altas, ediciones y borrados', function () {
    loginAs('master', 'secreto1');
    $faker = \Faker\Factory::create('ja_JP');
    $faker->seed($this->seedS4);
    $semilla = "semilla {$this->seedS4}";

    // オススメ: alta, inválida (sin título), modificación, 表示情報を更新 y borrado
    $form = fn (array $o = []) => $o + [
        'act' => 'new', 'tb_shop_cd' => (string) $faker->randomElement(['', '1', '2', '3', '4']), 'hyouji_flg' => '',
        'news_year' => (string) $faker->randomElement([2024, 2026, 2028]), 'news_month' => '02', 'news_day' => '29',
        'title' => mb_substr($faker->realText(60), 0, 50), 'link_type' => 'http://', 'link' => 'example.com',
        'news_naiyou' => $faker->realText(300), 'pic_name' => '', 'pic_link' => '', 'push' => '0',
    ];
    $antes = Recommendation::query()->withDeleted()->count();
    $this->post(route('admin.mypage.recommendations.store'), $form())->assertOk();
    // El título vacío se admite como en el legacy (RecommendationRequest: nullable); inválida = fecha mal formada
    $this->post(route('admin.mypage.recommendations.store'), $form(['news_year' => '２０２６', 'news_day' => '32']))->assertStatus(302);
    expect(Recommendation::query()->withDeleted()->count())->toBe($antes + 1, $semilla);
    $cd = Recommendation::query()->max('cd');
    $this->post(route('admin.mypage.recommendations.store'), $form(['act' => 'up', 'cd' => $cd, 'title' => '修正🍣']))->assertOk();
    expect(Recommendation::query()->find($cd)->title)->toBe('修正🍣', $semilla);
    $this->post(route('admin.mypage.recommendations.index'), ['update_hyouji_flg' => 'update', 'update_cd' => [$cd]])->assertOk();
    $this->post(route('admin.mypage.recommendations.destroy'), ['delete_flg' => 'del', 'cd' => $cd])->assertOk();
    expect(Recommendation::query()->find($cd))->toBeNull();

    // 求人職種 y 求人
    $this->post(route('admin.mypage.recruit-categories.store'), ['act' => 'new', 'shop_cd' => '2', 'cate_name' => 'ﾃｽﾄ職種'.$faker->randomNumber(3)])->assertSessionHasNoErrors();
    $category = RecruitCategory::query()->max('cd');
    $recruit = fn (array $o = []) => $o + [
        'boshu_headline' => mb_substr($faker->realText(80), 0, 60), 'tb_shop_cd' => '2', 'boshu_shokushu' => (string) $category,
        'shigoto_naiyou' => $faker->realText(200), 'tantou' => $faker->lastName, 'tel' => $faker->phoneNumber,
        'pic_name1' => '', 'pic_name2' => '', 'act' => 'up',
    ];
    $antes = Recruit::query()->withDeleted()->count();
    $this->from(route('admin.mypage.recruits.create'))->post(route('admin.mypage.recruits.store'), $recruit(['boshu_headline' => '']))->assertRedirect(route('admin.mypage.recruits.create'));
    $this->post(route('admin.mypage.recruits.store'), $recruit())->assertSessionHasNoErrors();
    expect(Recruit::query()->withDeleted()->count())->toBe($antes + 1, $semilla);
    $cd = Recruit::query()->max('cd');
    $this->post(route('admin.mypage.recruits.update', ['cd' => $cd]), $recruit(['boshu_headline' => '修正 ﾊﾝｶｸ']))->assertSessionHasNoErrors();
    expect(Recruit::query()->find($cd)->boshu_headline)->toBe('修正 ﾊﾝｶｸ', $semilla);
    $this->post(route('admin.mypage.recruits.destroy'), ['delete_flg' => 'del', 'cd' => $cd])->assertSessionHasNoErrors();
    $this->post(route('admin.mypage.recruit-categories.destroy'), ['delete_flg' => 'del', 'cd' => $category])->assertSessionHasNoErrors();
    expect(Recruit::query()->find($cd))->toBeNull()
        ->and(RecruitCategory::query()->find($category))->toBeNull();

    // ガチャリン: 利用設定, 回数 y plazo (válido e inválido)
    $url = route('admin.mypage.lottery.update');
    $this->post($url, ['act' => 'change_kujibiki_max', 'kujibiki_max' => (string) $faker->numberBetween(1, 9)])->assertRedirect();
    $this->post($url, ['act' => 'change_kujibiki_max', 'kujibiki_max' => 'abc'])->assertRedirect();
    $this->post($url, ['act' => 'change_kujibiki_limit_flg', 'kujibiki_limit_flg' => '5', 'time_limit' => '2028/02/29'])->assertRedirect();

    expect($this->errores)->toBe([], $semilla);
});

it('POST principales de 端末管理 con datos aleatorios: 素材, プログラム, ディスプレイ, ペーパーサイネージ e ICカード', function () {
    loginAs('master', 'secreto1');
    $faker = \Faker\Factory::create('ja_JP');
    $faker->seed($this->seedS4);
    $semilla = "semilla {$this->seedS4}";

    // 放映素材
    $material = fn (array $o = []) => $o + [
        'title' => mb_substr($faker->realText(120), 0, 100), 'comment' => '店頭', 'filetype' => SignageMaterial::FILETYPE_IMAGE,
        'categorize_value_0' => '', 'categorize_value_0_new' => 'ｷｾﾂ',
        'pic_flg' => [0 => '0', 1 => '0', 2 => '0', 3 => '0', 4 => '0', 10 => '0', 20 => '0'],
        'pic_extension' => [0 => '', 1 => '', 2 => '', 3 => '', 4 => '', 10 => '', 20 => ''],
        'pic_max' => '5', 'play_frame_sec' => (string) $faker->numberBetween(1, 999), 'hb_which' => '1', 'act' => 'up',
    ];
    $antes = SignageMaterial::query()->withDeleted()->count();
    $this->post(route('admin.terminales.signage-materials.store'), $material(['title' => '']))->assertStatus(302);
    $this->post(route('admin.terminales.signage-materials.store'), $material())->assertOk();
    expect(SignageMaterial::query()->withDeleted()->count())->toBe($antes + 1, $semilla);
    $cd = SignageMaterial::query()->max('cd');
    $this->post(route('admin.terminales.signage-materials.update', $cd), $material(['title' => '修正😀']))->assertOk();
    expect(SignageMaterial::query()->find($cd)->title)->toBe('修正😀', $semilla);
    $this->post(route('admin.terminales.signage-materials.destroy', $cd), ['delete_flg' => 'del', 'cd' => $cd])->assertOk();
    expect(SignageMaterial::query()->find($cd))->toBeNull();

    // 放映プログラム
    $materiales = SignageMaterial::query()->orderBy('cd')->limit(3)->pluck('cd')->map(fn ($c) => (string) $c)->all();
    $program = fn (array $o = []) => $o + [
        'name' => mb_substr($faker->realText(120), 0, 100), 'telop_comment' => $faker->realText(100), 'vertical_setting' => $faker->randomElement(['landscape', 'portrait']),
        'disp_conf' => '1', 'act_flg' => '', 'feli_act_flg' => '', 'mypage_act_flg' => '', 'non_coupon_flg' => '', 'comment' => '',
        'tb_mycoupon_master_max' => '0', 'system_tb_mycoupon_master_max' => '0',
        'tb_screensaver_cd' => $materiales, 'act' => 'up',
    ];
    $antes = SignageProgram::query()->withDeleted()->count();
    $this->post(route('admin.terminales.signage-programs.store'), $program(['name' => '']))->assertStatus(302);
    $this->post(route('admin.terminales.signage-programs.store'), $program(['hb_which' => '0']))->assertOk();
    expect(SignageProgram::query()->withDeleted()->count())->toBe($antes + 1, $semilla);
    $cd = SignageProgram::query()->max('cd');
    $this->post(route('admin.terminales.signage-programs.update', $cd), $program(['name' => '修正 ﾌﾟﾛｸﾞﾗﾑ']))->assertOk();
    Storage::disk('public')->assertExists("hp/uploads/c7/display/{$cd}.xml");

    // ディスプレイ (con la プログラム nueva) y borrado de ambas
    $antes = SignageDisplay::query()->withDeleted()->count();
    $this->post(route('admin.terminales.signage-displays.store'), ['name' => '', 'tb_c7_movie_program_cds' => (string) $cd])->assertStatus(302);
    $this->post(route('admin.terminales.signage-displays.store'), ['name' => '入口𠮷', 'comment' => '', 'tb_c7_movie_program_cds' => (string) $cd, 'hb_which' => '0', 'act' => 'up'])->assertOk();
    expect(SignageDisplay::query()->withDeleted()->count())->toBe($antes + 1, $semilla);
    $display = SignageDisplay::query()->max('cd');
    $this->post(route('admin.terminales.signage-displays.update', $display), ['name' => '入口2', 'tb_c7_movie_program_cds' => (string) $cd])->assertOk();
    $this->get("/digitalsignage/index2.php?shop_cd=1&display_cd={$display}")->assertOk();
    $this->post(route('admin.terminales.signage-displays.destroy', $display), ['delete_flg' => 'del', 'cd' => $display])->assertOk();
    $this->post(route('admin.terminales.signage-programs.destroy', $cd), ['delete_flg' => 'del', 'cd' => $cd])->assertOk();
    expect(SignageDisplay::query()->find($display))->toBeNull()->and(SignageProgram::query()->find($cd))->toBeNull();

    // ペーパーサイネージ: alta, inválida, cambio, 停止 y borrado
    $control = fn (array $d) => $this->post(route('legacy.terminales.paper-card-control'), $d);
    $id = 'qa-'.$faker->bothify('??##');
    $control(['type' => 'new', 'id' => $id, 'title' => $faker->realText(30), 'url' => 'https://example.com/'.$faker->slug])->assertOk();
    $control(['type' => 'new', 'title' => 'x', 'url' => ''])->assertSee('入力項目が空白です。');
    $card = PaperCard::query()->where('id', $id)->firstOrFail();
    $control(['type' => 'update', 'cd' => $card->cd, 'id' => $id, 'title' => '修正', 'url' => 'https://example.com/x', 'returnfunc' => 1])->assertOk();
    $control(['type' => 'hyouji_switch', 'cd' => $card->cd, 'hyouji_flg' => '9'])->assertSee('変更しました。');
    $this->get(route('admin.terminales.paper-cards.aggregate', ['cd' => $card->cd]))->assertOk();
    $control(['type' => 'delete', 'cd' => $card->cd, 'returnfunc' => 1])->assertOk();
    expect(PaperCard::query()->find($card->cd))->toBeNull();

    // ICカード: asignar una libre a un socio sin tarjeta y quitarla
    $libre = FelicaCard::query()->whereNull('tb_customer_cd')->where('flg', '1')->orderBy('cd')->first();
    $socio = DB::table('tb_customer')->where('touroku_kubun', '2')->where('disp_flg', '1')->where('felica_no', '')->orderBy('cd')->value('cd');
    if ($libre && $socio) {
        $this->post(route('admin.terminales.felica-cards.update'), [
            'cnt' => 1, 'shop_cd0' => $libre->tb_shop_cd, 'main_table_cd0' => $libre->cd, 'kaiin_cd0' => $socio, 'act' => '更新する',
        ])->assertRedirect();
        expect($libre->fresh()->tb_customer_cd)->toBe((int) $socio, $semilla);
    }
    $this->post(route('admin.terminales.felica-cards.update'), ['cnt' => 1, 'shop_cd0' => 1, 'main_table_cd0' => 999999, 'kaiin_cd0' => 'x'])->assertStatus(302);

    expect($this->errores)->toBe([], $semilla);
});

it('los reproductores muestran los datos aleatorios: XML de cada programa, floormap y signage/view de cada terminal', function () {
    $fallos = [];
    foreach (SignageDisplay::query()->get() as $display) {
        $status = $this->get("/digitalsignage/index2.php?shop_cd={$display->tb_shop_cd}&display_cd={$display->cd}")->getStatusCode();
        if ($status !== 200) {
            $fallos[] = "{$status} display {$display->cd}";
        }
    }
    foreach (SignageProgram::query()->where('disp_conf', SignageProgram::CONF_FILES)->pluck('cd') as $cd) {
        $response = $this->get("/hp/uploads/c7/display/{$cd}.xml");
        if ($response->getStatusCode() !== 200 || ! str_contains((string) $response->getContent(), '<')) {
            $fallos[] = "{$response->getStatusCode()} xml {$cd}";
        }
    }
    $floormap = $this->get('/hp/uploads/c7/display/floormap.xml');
    foreach (SignageWebTerminal::query()->pluck('cd') as $cd) {
        $status = $this->get("/signage/view/index.php?cd={$cd}")->getStatusCode();
        $poll = $this->get("/signage/view/ajax.php?cd={$cd}")->getStatusCode();
        if ($status >= 500 || $poll >= 500) {
            $fallos[] = "{$status}/{$poll} signage terminal {$cd}";
        }
    }

    expect($fallos)->toBe([], "semilla {$this->seedS4}")
        ->and($floormap->getStatusCode())->toBe(200)
        ->and($this->errores)->toBe([], "semilla {$this->seedS4}");
});
