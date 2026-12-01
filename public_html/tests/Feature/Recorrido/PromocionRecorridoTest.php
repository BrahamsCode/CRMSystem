<?php

use App\Mail\Promotions\PromotionMail;
use App\Models\Customers\Customer;
use App\Services\Promotions\LegacyTime;
use App\Services\Promotions\MailSender;
use App\Services\Promotions\PointRuleResolver;
use App\Support\LegacyText;
use Database\Seeders\Aleatorio\PromocionAleatorioSeeder;
use Database\Seeders\Demo\NucleoDemoSeeder;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;

require_once __DIR__.'/../Nucleo/helpers.php';
require_once __DIR__.'/helpers.php';

/*
 * Fase de pruebas con datos aleatorios, Tarea B (Doc/planificacion/fase-pruebas-aleatorias.md): 販売促進管理 con los
 * datos de PromocionAleatorioSeeder y una semilla aleatoria (CRM_SEED=<n> la repite; sale en el mensaje si falla).
 */

/**
 * Base común de S1 (backup mínimo, catálogos, DemoSeeder y aleatorio del núcleo: tiendas, 店長, qa_partial), 40 socios
 * y el lote aleatorio de promoción. Devuelve la semilla.
 */
function promoRecorridoSeed(): int
{
    $seed = seedNucleoAleatorio();
    Customer::factory()->count(40)->sequence(fn ($s) => ['tb_shop_cd' => $s->index % 4 + 1, 'mailmaga_email_type' => ['パソコン', 'docomo', 'au', 'SoftBank', ''][$s->index % 5]])->create();
    test()->seed(PromocionAleatorioSeeder::class);

    return $seed;
}

/** Errores que llegan al log (una excepción en una pantalla se reporta como error aunque la respuesta no sea 500) */
function promoRecorridoLogErrors(): Closure
{
    $errors = [];
    Event::listen(MessageLogged::class, function (MessageLogged $e) use (&$errors) {
        if (in_array($e->level, ['error', 'critical', 'alert', 'emergency'], true)) {
            $errors[] = mb_substr($e->message, 0, 300);
        }
    });

    return function () use (&$errors) {
        $out = $errors;
        $errors = [];

        return $out;
    };
}

function promoRecorridoLogin(string $loginId, string $password): void
{
    Auth::guard('admin')->logout();
    test()->flushSession();
    loginAs($loginId, $password)->assertRedirect();
}

/** Rutas GET de promoción sin parámetros de ruta (los de query van en promoRecorridoDetails) */
function promoRecorridoGetRoutes(): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($r) => in_array('GET', $r->methods(), true)
            && preg_match('/^(admin|legacy|publico)\.promocion\./', (string) $r->getName())
            && ! str_contains($r->uri(), '{'))
        ->map(fn ($r) => '/'.$r->uri())->unique()->sort()->values()->all();
}

/** URL de detalle con registros del lote aleatorio (uno al azar de cada tipo) */
function promoRecorridoDetails(): array
{
    $mark = PromocionAleatorioSeeder::MARK;
    // Al azar con array_rand (sigue a mt_srand; RANDOM() de PG no se repite con la semilla)
    $pick = fn ($query) => ($cds = $query->orderBy('cd')->pluck('cd')->all()) ? Arr::random($cds) : null;
    $mail = fn (string $type, string $status) => $pick(DB::table('mailmag_master')->where('備考', $mark)->where('type_flg', $type)->where('配信状況', $status)
        ->where('disp_flg', '<>', '9'));
    $one = fn (string $table, ?Closure $where = null) => $pick($where ? $where(DB::table($table)) : DB::table($table));
    $anketo = $one('tb_c3_anketo_cate');
    $anketo2 = $one('tb_c3_anketo2_cate');
    $answer2 = DB::table('tb_c3_anketo2_sub')->where('cd', $one('tb_c3_anketo2_sub'))->first(['tb_c3_anketo_cate_cd', 'tb_customer_cd', 'category_inner_group']);
    $coupon = $one('tb_mycoupon_master');
    $push = $one('push_master');
    $alert = $one('point_shikkou_alert');

    $urls = [
        route('admin.promocion.mail.show', ['mailmagcd' => $mail('', '2')]),
        route('admin.promocion.mail.recipients', ['mailmagcd' => $mail('', '2'), 'page' => 2]),
        route('admin.promocion.mail.edit', ['mailmagcd' => $mail('', '1')]),
        route('admin.promocion.deco.show', ['mailmagcd' => $mail('deco', '2')]),
        route('admin.promocion.deco.edit', ['mailmagcd' => $mail('deco', '1')]),
        route('admin.promocion.coupons.mail.show', ['mailmagcd' => $mail('coupon', '2')]),
        route('admin.promocion.coupons.mail.recipients', ['mailmagcd' => $mail('coupon', '2')]),
        route('admin.promocion.auto.edit', ['mailmagcd' => $mail('auto', '1')]),
        route('admin.promocion.auto.edit', ['mailmagcd' => $mail('autodeco', '1')]),
        route('admin.promocion.follow.edit', ['mailmagcd' => $mail('follow', '1')]),
        route('admin.promocion.follow.edit', ['mailmagcd' => $mail('followdeco', '1')]),
        route('admin.promocion.reminder.edit', ['mailmagcd' => $mail('yoyaku', '1')]),
        route('admin.promocion.reminder.edit', ['mailmagcd' => $mail('remdeco', '1')]),
        route('admin.promocion.mail.past', ['page' => 2]),
        route('admin.promocion.mail.past', ['from_year' => '2024', 'from_month' => '02', 'from_day' => '29']),
        route('admin.promocion.deco.past', ['page' => 2]),
        route('admin.promocion.coupons.show', ['cd' => $coupon]),
        route('admin.promocion.coupons.edit', ['cd' => $coupon]),
        route('admin.promocion.coupons.stats.show', ['cd' => $coupon, 'shop_cd' => '-1']),
        route('admin.promocion.coupons.index', ['shop_cd' => -1, 'page' => 2]),
        route('admin.promocion.coupons.ranking', ['shop' => '2']),
        route('admin.promocion.anketo.edit', ['cd' => $anketo]),
        route('admin.promocion.anketo.show', ['cd' => $anketo]),
        route('admin.promocion.anketo.forms.index', ['pcd' => $anketo]),
        route('admin.promocion.anketo.forms.show', ['cd' => $one('tb_c3_anketo_form')]),
        route('admin.promocion.anketo.analyze', ['pcd' => $anketo]),
        route('admin.promocion.anketo.answer', ['pcd' => $anketo, 'fcd' => $one('tb_c3_anketo_form')]),
        route('admin.promocion.anketo.test', ['pcd' => $anketo]),
        route('admin.promocion.anketo.index', ['which' => 'sended']),
        route('admin.promocion.anketo2.forms.index', ['pcd' => $anketo2]),
        route('admin.promocion.anketo2.analyze', ['pcd' => $anketo2]),
        route('admin.promocion.anketo2.answers', ['pcd' => $anketo2]),
        route('admin.promocion.anketo2.test', ['pcd' => $anketo2]),
        route('admin.promocion.push.show', ['pushcd' => $push]),
        route('admin.promocion.push.show', ['pushcd' => $push, 'data_type' => 'mailmaga']),
        route('admin.promocion.push.history.show', ['master_cd' => $push, 'type' => 'haishin']),
        route('admin.promocion.push.history.show', ['master_cd' => $push, 'type' => 'eturan']),
        route('admin.promocion.push.past', ['sort_value' => 'opne_rate']),
        route('admin.promocion.points.rules.edit', ['cd' => $one('tb_point_rules')]),
        route('admin.promocion.stamps.rules.edit', ['cd' => $one('tb_stamp_rules')]),
        route('admin.promocion.templates.entry', ['cd' => $one('tb_mail_template')]),
        route('admin.promocion.template-categories.index', ['cd' => $one('tb_mail_template_category')]),
        route('admin.promocion.test-addresses.index', ['shop' => -1]),
        route('admin.promocion.news.index', ['cd' => $one('tb_digital_signage')]),
        route('admin.promocion.points.template', ['type' => 'alert']),
        route('admin.promocion.points.template', ['type' => 'shikkou']),
        route('admin.promocion.points.template', ['type' => 'shikkou_alert', 'cd' => $alert]),
        route('admin.promocion.stamps.template', ['type' => 'alert']),
        route('admin.promocion.stamps.template', ['type' => 'shikkou']),
        route('admin.promocion.visit.stats', ['kikan' => 2]),
    ];
    foreach (['scheduled', 'follow', 'auto'] as $type) {
        $urls[] = route('admin.promocion.push.follow-list', ['type_flg' => $type]);
        $urls[] = route('admin.promocion.push.create', ['type_flg' => $type, 'cd' => $one('push_follow_master', fn ($q) => $q->where('type_flg', $type)->where('disp_flg', '<>', '9'))]);
    }
    foreach (['base', 'mailmaga', 'mycolle', 'point'] as $type) {
        $urls[] = route('admin.promocion.base.show', ['type' => $type]);
    }
    foreach (['anketo', 'anketo2'] as $family) {
        $form = DB::table("tb_c3_{$family}_form")->where('cd', $one("tb_c3_{$family}_form"))->first(['cd', 'tb_c3_anketo_cate_cd']);
        if ($form) {
            $urls[] = route("admin.promocion.{$family}.forms.edit", ['pcd' => $form->tb_c3_anketo_cate_cd, 'cd' => $form->cd]);
        }
    }
    if ($answer2) {
        $urls[] = route('admin.promocion.anketo2.answers.show', ['pcd' => $answer2->tb_c3_anketo_cate_cd, 'ccd' => $answer2->tb_customer_cd, 'group' => $answer2->category_inner_group]);
    }

    return $urls;
}

/** GET de todas las rutas y detalles; devuelve [url => estado] y falla con la semilla ante 5xx o errores en el log */
function promoRecorridoWalk(int $seed, string $who, Closure $logErrors): array
{
    $statuses = [];
    foreach ([...promoRecorridoGetRoutes(), ...promoRecorridoDetails()] as $url) {
        $response = test()->get($url);
        $status = $response->getStatusCode();
        // Una redirección al login sería una expulsión: se compara aparte
        $statuses[$url] = $status === 302 ? '302 '.$response->headers->get('Location') : $status;
        $errors = $logErrors();
        expect($status)->toBeLessThan(500, "CRM_SEED={$seed} {$who} GET {$url} respondió {$status}: ".implode(' | ', $errors))
            ->and($errors)->toBe([], "CRM_SEED={$seed} {$who} GET {$url} dejó errores en el log");
    }

    return $statuses;
}

it('recorre todas las pantallas GET de promoción como master, 店長 y staff limitado sin 500 y con 403 donde toca', function () {
    $seed = promoRecorridoSeed();
    $logErrors = promoRecorridoLogErrors();

    promoRecorridoLogin('master', 'secreto1');
    $master = promoRecorridoWalk($seed, 'master', $logErrors);
    expect(count($master))->toBeGreaterThan(150)
        ->and(array_keys(array_filter($master, fn ($s) => $s === 403)))->toBe([], "CRM_SEED={$seed}: master no tiene ningún 403");

    // 店長 de 梅田店: todos los permisos; los registros de otras tiendas los cierra canSeeMail/ownsCoupon/ownsRule (redirección)
    promoRecorridoLogin('tencho_umeda', NucleoDemoSeeder::DEMO_PASSWORD);
    $tencho = promoRecorridoWalk($seed, 'tencho_umeda', $logErrors);
    expect(array_keys(array_filter($tencho, fn ($s) => $s === 403)))->toBe([], "CRM_SEED={$seed}: el 店長 tiene todos los permisos");

    // QA部分権限: solo 閲覧 → カードリーダ設定 (kengen 1012 編集) prohibida, como el legacy
    promoRecorridoLogin('qa_partial', NucleoDemoSeeder::LIMITED_PASSWORD);
    $limited = promoRecorridoWalk($seed, 'qa_partial', $logErrors);
    $forbidden = array_keys(array_filter($limited, fn ($s) => $s === 403));
    // (la URL legacy touch_config.php redirige a la nueva, que es la que responde 403)
    expect($forbidden)->toBe(['/admin/promocion/visit/touch_config'], "CRM_SEED={$seed}: 403 de qa_partial");
    if (getenv('RECORRIDO_DUMP')) {
        file_put_contents(storage_path('app/recorrido-promocion.json'), json_encode(compact('master', 'tencho', 'limited'), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
});

it('lleva cada entrada del menú de 販売促進管理 a una pantalla que funciona', function () {
    $seed = promoRecorridoSeed();
    $logErrors = promoRecorridoLogErrors();
    promoRecorridoLogin('master', 'secreto1');
    $html = $this->get('/system/category3/index.php')->assertOk()->getContent();

    // Enlaces del menú lateral (accordion) y de la portada hacia category3 / promoción
    preg_match_all('/href="([^"#]*(?:\/system\/category3\/|\/admin\/promocion\/)[^"#]*)"/', $html, $m);
    $links = array_values(array_unique(array_map(fn ($u) => html_entity_decode($u), $m[1])));
    expect(count($links))->toBeGreaterThan(30, "CRM_SEED={$seed}");
    foreach ($links as $link) {
        $path = preg_replace('#^https?://[^/]+#', '', $link);
        $response = $this->followingRedirects()->get($path);
        expect($response->getStatusCode())->toBe(200, "CRM_SEED={$seed} menú {$path}")
            ->and($logErrors())->toBe([], "CRM_SEED={$seed} menú {$path}");
    }
    if (getenv('RECORRIDO_DUMP')) {
        file_put_contents(storage_path('app/recorrido-promocion-menu.json'), json_encode($links, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
});

it('pinta 前へ/次へ del diálogo de 例外顧客 como enlaces a fnc_SetKaiinReigaiDialog, sin imágenes (B.3: imgbtn_next_off.gif daba 404; UI moderna: x-ui.pager)', function () {
    $rows = collect(range(16, 30))->map(fn ($cd) => (object) ['cd' => $cd, 'id' => "A{$cd}", 'name' => "会員{$cd}", 'email1' => "a{$cd}@example.com"]);
    $html = view('admin.promocion.inc.ajax.reigai_kaiin', ['rows' => $rows, 'page' => 2, 'maxPage' => 3, 'total' => 40, 'excluded' => []])->render();

    expect($html)->toContain('href="javascript:fnc_SetKaiinReigaiDialog(1, reigai_kaiin_cds);" rel="prev"')
        ->and($html)->toContain('href="javascript:fnc_SetKaiinReigaiDialog(3, reigai_kaiin_cds);" rel="next"')
        ->and($html)->toContain('<span aria-current="page">2</span>')
        ->and($html)->not->toContain('<img')
        ->and($html)->not->toContain('imgbtn_');
});

it('da de alta, modifica y borra cupones y reglas con datos aleatorios válidos e inválidos', function () {
    $seed = promoRecorridoSeed();
    $logErrors = promoRecorridoLogErrors();
    promoRecorridoLogin('master', 'secreto1');
    $msg = "CRM_SEED={$seed}";
    $title = mb_substr(fake()->realText(60), 0, mt_rand(1, 50)).'🎉ｶﾀｶﾅ';

    // Cupón: inválido (sin tienda ni título) y válido; modificación y borrado lógico
    $this->post(route('admin.promocion.coupons.create'), ['act' => 'up', 'tb_shop_cd' => '', 'title' => '', 'coupon_kubun' => '', 'limit_flg' => '0'])
        ->assertOk()->assertSee('※');
    $before = DB::table('tb_mycoupon_master')->count();
    $limit = (string) mt_rand(1, 5);
    $this->post(route('admin.promocion.coupons.create'), ['act' => 'up', 'tb_shop_cd' => (string) Arr::random(['-1', '1', '2']), 'title' => $title,
        'comment' => fake()->realText(100), 'coupon_kubun' => '', 'limit_flg' => $limit,
        'time_limit' => match ($limit) {
            '4' => (string) mt_rand(1, 365), '5' => '2028/02/29', default => ''
        }, 'attention' => ['注意', '', '＆<>']])
        ->assertRedirect();
    $cd = (int) DB::table('tb_mycoupon_master')->max('cd');
    expect(DB::table('tb_mycoupon_master')->count())->toBe($before + 1, $msg)
        // get_form() del legacy: recorta y cambia ' → ’, " → (nada), \ → ￥
        ->and(DB::table('tb_mycoupon_master')->where('cd', $cd)->value('title'))->toBe(LegacyText::form($title), $msg);
    $this->get(route('admin.promocion.coupons.show', ['cd' => $cd]))->assertOk()->assertSee(e(LegacyText::form($title)), false);
    $this->post(route('admin.promocion.coupons.edit'), ['act' => 'up', 'cd' => (string) $cd, 'tb_shop_cd' => '1', 'title' => 'QA-S3 修正', 'coupon_kubun' => '', 'limit_flg' => '1'])
        ->assertRedirect();
    $this->post(route('admin.promocion.coupons.destroy'), ['delete_flg' => 'del', 'cd' => (string) $cd, 'shop_cd' => '-1', 'coupon_kubun' => '', 'page' => '1', 'kensu' => '20'])
        ->assertOk()->assertSee('削除中です。');
    expect(DB::table('tb_mycoupon_master')->where('cd', $cd)->value('disp_flg'))->toBe('9', $msg);

    // Reglas de puntos y sellos: inválida (fin antes del inicio) y válida de un tipo al azar; modificación y borrado físico
    foreach (['points' => 'tb_point_rules', 'stamps' => 'tb_stamp_rules'] as $prefix => $table) {
        $count = $prefix === 'points' ? 'point_count' : 'stamp_count';
        $this->post(route("admin.promocion.{$prefix}.rules.create"), ['act' => 'up', 'tb_shop_cd' => '1', 'type_flg' => '1', 'start_time' => '1500', 'end_time' => '900'])
            ->assertOk()->assertSee('※終了時間は開始時間より前の時間です。');
        $type = (string) mt_rand(1, 5);
        $from = mt_rand(0, 22);
        $data = ['act' => 'up', 'tb_shop_cd' => (string) Arr::random(['-1', '1', '2']), 'type_flg' => $type, $count => (string) mt_rand(0, 10)] + match ($type) {
            '1' => ['start_time' => (string) ($from * 100), 'end_time' => (string) (mt_rand($from + 1, 24) * 100)],
            '2' => ['day_of_week' => (string) mt_rand(0, 6), 'start_time' => (string) ($from * 100), 'end_time' => (string) (mt_rand($from + 1, 24) * 100)],
            '3' => ['start_year' => '2028', 'start_month' => '02', 'start_day' => '01', 'start_time' => '0:00', 'end_year' => '2028', 'end_month' => '02', 'end_day' => '29', 'end_time' => '23:00'],
            '4' => ['start_time' => (string) Arr::random([1, 15, 31, 32])],
            default => ['start_year' => '2024', 'start_month' => '02', 'start_day' => '29'],
        };
        $before = DB::table($table)->count();
        $this->post(route("admin.promocion.{$prefix}.rules.create"), $data)->assertRedirect();
        $rule = (int) DB::table($table)->max('cd');
        expect(DB::table($table)->count())->toBe($before + 1, "{$msg} {$prefix} tipo {$type}")
            ->and(DB::table($table)->where('cd', $rule)->value('type_flg'))->toBe($type, $msg);
        $this->get(route("admin.promocion.{$prefix}.rules.edit", ['cd' => $rule]))->assertOk();
        $this->post(route("admin.promocion.{$prefix}.rules.edit"), ['cd' => (string) $rule] + $data)->assertRedirect();
        $this->post(route("admin.promocion.{$prefix}.rules.destroy"), ['cd' => (string) $rule, 'page' => '1', 'kensu' => '10'])->assertOk()->assertSee('削除中です。');
        expect(DB::table($table)->where('cd', $rule)->exists())->toBeFalse($msg);
    }

    expect($logErrors())->toBe([], $msg);
});

it('envía un programado al azar del lote solo a log (Mail::fake), una vez a cada socio y con su 配信総数', function () {
    Mail::fake();
    Http::fake();
    config(['crm.gapi.enabled' => false]);
    $seed = promoRecorridoSeed();
    $msg = "CRM_SEED={$seed}";
    $cds = DB::table('mailmag_master')->where('備考', PromocionAleatorioSeeder::MARK)->where('配信状況', '1')->where('disp_flg', '')
        ->whereIn('type_flg', ['', 'deco', 'coupon', 'anketo'])->orderBy('cd')->pluck('cd')->all();
    expect($cds)->not->toBe([], $msg);
    $cd = Arr::random($cds);
    $mail = DB::table('mailmag_master')->where('cd', $cd)->first();
    $couponsBefore = DB::table('tb_mycoupon')->count();
    // 配信先 (mailmag_sended_log) activo o no, con tope al azar, como admin_master del legacy
    [$logOn, $logMax] = [mt_rand(0, 1) === 1, mt_rand(1, 60)];
    DB::table('admin_master')->update(['mailmag_sended_log' => $logOn ? "1<>{$logMax}" : '']);

    $counts = app(MailSender::class)->send((int) $cd);

    $to = [];
    Mail::assertSent(PromotionMail::class, function (PromotionMail $m) use (&$to) {
        $to[] = $m->to[0]['address'];

        return true;
    });
    $total = (int) DB::table('mailmag_master')->where('cd', $cd)->value('配信総数');
    expect($counts)->toBeArray($msg)
        ->and(count($to))->toBe(count(array_unique($to)), "{$msg} sin repetidos")
        ->and(DB::table('mailmag_sended_log')->where('mailmag_master_cd', $cd)->count())->toBe($logOn ? min($total, $logMax) : 0, "{$msg} 配信先 (tope {$logMax})")
        ->and(DB::table('mailmag_master')->where('cd', $cd)->value('配信状況'))->toBe('2', $msg);
    // Correo a cada destinatario (más, si la hay, la copia a la dirección del sistema)
    expect(count($to))->toBeGreaterThanOrEqual($total, $msg);
    if ($mail->type_flg === 'coupon' && $mail->type_data_cd) {
        expect(DB::table('tb_mycoupon')->count() - $couponsBefore)->toBe($total, "{$msg} un cupón por destinatario");
    }
    Http::assertNothingSent();
});

/**
 * Point::getPointCount / cStamp::getStampCount del legacy, con sus mismas consultas en el mismo orden
 * (system/class/Point.php l. 542, cStamp.php l. 194). «Hoy» = $at (la prueba viaja a esa fecha: el legacy usa date("j")).
 */
function promoLegacyRuleCount(string $table, string $column, int $shopCd, ?array $customer, Carbon $at): int
{
    $now = $at->getTimestamp();
    $dow = (int) $at->format('w');
    $hm = (int) ($at->format('G').$at->format('i'));
    $rankWhere = '';
    if ($customer !== null && $table === 'tb_point_rules') {
        $names = DB::table('tb_base_system_grandchild')->where('system_name', 'like', '顧客ランク%')->where('system_flg', '1')->pluck('system_name');
        $kingaku = $names->contains(fn ($n) => str_contains($n, '金額'));
        $raiten = $names->contains(fn ($n) => ! str_contains($n, '金額') && str_contains($n, '来店'));
        if ($kingaku) {
            $rankWhere .= " ( COALESCE(tb_kingaku_rank_master_cds, '') = '' ".($customer['kingaku_rank_now'] ? " OR '".$customer['kingaku_rank_now']."' = ANY(STRING_TO_ARRAY(tb_kingaku_rank_master_cds, ',')) " : '').') AND';
        }
        if ($raiten) {
            $rankWhere .= " ( COALESCE(tb_raiten_rank_master_cds, '') = '' ".($customer['raiten_rank_now'] ? " OR '".$customer['raiten_rank_now']."' = ANY(STRING_TO_ARRAY(tb_raiten_rank_master_cds, ',')) " : '').') AND';
        }
    }
    foreach ([$shopCd, -1] as $shop) {
        $where = "hyouji_flg <> '9' AND tb_shop_cd={$shop} AND{$rankWhere}";
        $sqls = [
            "type_flg='5' AND start_time <= {$now} AND end_time > {$now}",
            "type_flg='4' AND start_time = {$at->day}",
            $at->day === $at->daysInMonth ? "type_flg='4' AND start_time = 32" : null,
            "type_flg='3' AND start_time <= {$now} AND end_time > {$now}",
            "type_flg='2' AND day_of_week = {$dow} AND start_time <= {$hm} AND end_time > {$hm}",
            "type_flg='1' AND start_time <= {$hm} AND end_time > {$hm}",
        ];
        foreach (array_filter($sqls) as $sql) {
            $row = DB::selectOne("SELECT * FROM {$table} WHERE {$where} {$sql} ORDER BY update_date DESC");
            if ($row) {
                return (int) $row->{$column};
            }
        }
    }

    return 1;
}

it('calcula puntos y sellos por regla (con rangos) igual que la fórmula del legacy', function () {
    $seed = promoRecorridoSeed();
    $msg = "CRM_SEED={$seed}";
    // Sistemas de rangos activos o no, al azar; rangos de los socios del lote
    if (mt_rand(0, 1)) {
        DB::table('tb_base_system_grandchild')->insert(['cd' => 900, 'system_name' => '顧客ランク（使用金額ランク）', 'system_flg' => '1']);
    }
    if (mt_rand(0, 1)) {
        DB::table('tb_base_system_grandchild')->insert(['cd' => 901, 'system_name' => '顧客ランク（来店回数ランク）', 'system_flg' => '1']);
    }
    $kingaku = DB::table('tb_kingaku_rank_master')->pluck('cd')->all();
    $raiten = DB::table('tb_raiten_rank_master')->pluck('cd')->all();
    foreach (DB::table('tb_point_rules')->pluck('cd') as $cd) {
        DB::table('tb_point_rules')->where('cd', $cd)->update([
            'tb_kingaku_rank_master_cds' => $kingaku && mt_rand(0, 2) === 0 ? implode(',', Arr::random($kingaku, mt_rand(1, count($kingaku)))) : null,
            'tb_raiten_rank_master_cds' => $raiten && mt_rand(0, 2) === 0 ? implode(',', Arr::random($raiten, mt_rand(1, count($raiten)))) : null,
        ]);
    }
    $resolver = app(PointRuleResolver::class);
    $shops = DB::table('tb_shop')->pluck('cd')->map(fn ($cd) => (int) $cd)->all();

    // Fechas: las de las reglas (inicio, fin, ±1 s), fin de mes, 29/02 y horas al azar
    $moments = [];
    foreach (DB::table('tb_point_rules')->whereIn('type_flg', ['3', '5'])->get(['start_time', 'end_time']) as $r) {
        foreach ([(int) $r->start_time, (int) $r->end_time - 1, (int) $r->end_time] as $ts) {
            $moments[] = Carbon::createFromTimestamp($ts, LegacyTime::ZONE);
        }
    }
    for ($i = 0; $i < 25; $i++) {
        $moments[] = Carbon::now(LegacyTime::ZONE)->addDays(mt_rand(-400, 400))->setTime(mt_rand(0, 23), Arr::random([0, 1, 59]));
    }
    $moments[] = Carbon::create(2028, 2, 29, 12, 0, 0, LegacyTime::ZONE);
    $moments[] = Carbon::now(LegacyTime::ZONE)->endOfMonth()->setTime(23, 59);

    $checked = 0;
    foreach ($moments as $at) {
        $this->travelTo($at);
        $shop = Arr::random($shops);
        $customer = ['kingaku_rank_now' => $kingaku && mt_rand(0, 1) ? (string) Arr::random($kingaku) : '', 'raiten_rank_now' => $raiten && mt_rand(0, 1) ? (string) Arr::random($raiten) : ''];
        $when = "{$msg} tienda {$shop} ".$at->format('Y-m-d H:i:s');
        expect($resolver->points($shop, $customer, $at))->toBe(promoLegacyRuleCount('tb_point_rules', 'point_count', $shop, $customer, $at), "{$when} puntos")
            ->and($resolver->points($shop, null, $at))->toBe(promoLegacyRuleCount('tb_point_rules', 'point_count', $shop, null, $at), "{$when} puntos sin socio")
            ->and($resolver->stamps($shop, $at))->toBe(promoLegacyRuleCount('tb_stamp_rules', 'stamp_count', $shop, null, $at), "{$when} sellos");
        $checked++;
    }
    expect($checked)->toBeGreaterThan(25);
});

it('suma la ポイント集計 por tienda y concepto igual que ajax_point_aggregate.php', function () {
    $seed = promoRecorridoSeed();
    $msg = "CRM_SEED={$seed}";
    // tb_point_log aleatorio: cobros, ajustes ±, los conceptos de アプリ y otros
    $customers = DB::table('tb_customer')->pluck('cd')->all();
    $shops = [-1, ...DB::table('tb_shop')->where('disp_flg', '1')->pluck('cd')->map(fn ($cd) => (int) $cd)->all()];
    $actions = [null, 'crm:newRegist', 'mycolle:newRegist', 'mycolle:signUp', 'mycolle:introduce', 'mycolle:push', 'mycolle:checkIn', 'crm:pointGrant', 'mycolle:exchange', 'other'];
    $rows = [];
    for ($i = 1; $i <= 300; $i++) {
        $kaikei = mt_rand(0, 2) === 0 ? mt_rand(0, 50000) : null;
        $rows[] = [
            'cd' => $i, 'tb_shop_cd' => Arr::random($shops), 'tb_customer_cd' => Arr::random($customers),
            'touroku_date' => Carbon::create(2028, 2, 29, 0, 0, 0, LegacyTime::ZONE)->subDays(mt_rand(-5, 400))->addSeconds(mt_rand(0, 86399))->getTimestamp(),
            'kaikei' => $kaikei, 'shouhi_point' => mt_rand(0, 3) === 0 ? mt_rand(0, 500) : 0, 'jidou_point' => mt_rand(0, 200),
            'sounyu_point' => Arr::random([0, mt_rand(-300, 300), mt_rand(1, 1000)]), 'action_flg' => $kaikei === null ? Arr::random($actions) : null,
            'push_master_cd' => mt_rand(0, 9) === 0 ? 0 : null, 'disp_flg' => '1',
        ];
    }
    DB::table('tb_point_log')->insert($rows);
    promoRecorridoLogin('master', 'secreto1');

    foreach ([['', ''], ['2027/03/01', '2028/02/29'], ['2028-02-29', '']] as [$start, $end]) {
        $json = $this->post(route('admin.promocion.points.aggregate.ajax'), ['startDate' => $start, 'endDate' => $end])->assertOk()->json();
        expect($json['status'])->toBe('ok', $msg)->and(promoRecorridoPointsOf($json['data']['result']))->toEqual(promoLegacyPointAggregate($start, $end), "{$msg} {$start}〜{$end}");
    }
    expect($this->post(route('admin.promocion.points.aggregate.ajax'), ['startDate' => '2027/02/29'])->json('errorMsg'))->toBe('期間開始日付は不適切な形式です。');
});

/** [tienda => point] de la respuesta, sin los vacíos */
function promoRecorridoPointsOf(array $result): array
{
    return collect($result)->mapWithKeys(fn ($shop) => [(string) $shop['cd'] => promoRecorridoSorted($shop['point'] ?? null)])->filter()->all();
}

function promoRecorridoSorted(?array $point): ?array
{
    if (! $point) {
        return null;
    }
    foreach ($point as &$group) {
        ksort($group);
    }
    ksort($point);

    return $point;
}

/** ajax_point_aggregate.php (master): misma SQL y mismo reparto de 取得 / 利用 / 調整 */
function promoLegacyPointAggregate(string $start, string $end): array
{
    $where = [];
    if ($start !== '') {
        $where[] = 'touroku_date >= '.strtotime($start);
    }
    if ($end !== '') {
        $where[] = 'touroku_date <= '.strtotime($end.' 23:59:59');
    }
    $where = $where ? 'WHERE '.implode(' AND ', $where) : '';
    $rows = DB::select("SELECT tb_shop_cd, CASE WHEN kaikei IS NOT NULL THEN 'accounting' WHEN push_master_cd = 0 THEN 'mycolle:dailyLogin'
        WHEN action_flg ~ '^[crm:|mycolle:]' THEN action_flg WHEN kaikei IS NULL AND action_flg IS NULL THEN 'adjust' ELSE 'other' END AS action_flg,
        SUM(shouhi_point) AS shouhi_point, SUM(jidou_point) AS jidou_point, SUM(sounyu_point) AS sounyu_point FROM tb_point_log {$where} GROUP BY 1, 2 ORDER BY 1, 2");
    $data = [];
    foreach ($rows as $r) {
        [$shop, $flg, $shouhi, $jidou, $sounyu] = [(string) $r->tb_shop_cd, $r->action_flg, (int) $r->shouhi_point, (int) $r->jidou_point, (int) $r->sounyu_point];
        if (preg_match('/^(crm:newRegist|mycolle:newRegist|mycolle:signUp|mycolle:introduce|mycolle:push|mycolle:dailyLogin|mycolle:checkIn)$/', $flg)) {
            $data[$shop]['acquire'][$flg] = ($data[$shop]['acquire'][$flg] ?? 0) + $sounyu;
        } else {
            $data[$shop]['use'][$flg] = ($data[$shop]['use'][$flg] ?? 0) + $shouhi;
            $data[$shop]['acquire'][$flg] = ($data[$shop]['acquire'][$flg] ?? 0) + $jidou;
            if ($sounyu < 0) {
                $data[$shop]['use']['adjust'] = ($data[$shop]['use']['adjust'] ?? 0) + abs($sounyu);
            } else {
                $data[$shop]['acquire']['adjust'] = ($data[$shop]['acquire']['adjust'] ?? 0) + $sounyu;
            }
        }
    }
    // Solo las tiendas que pinta la respuesta (activas y 管理画面 = -1)
    $visible = ['-1', ...DB::table('tb_shop')->where('disp_flg', '1')->pluck('cd')->map(fn ($cd) => (string) $cd)->all()];

    return collect($data)->only($visible)->map(fn ($p) => promoRecorridoSorted($p))->all();
}
