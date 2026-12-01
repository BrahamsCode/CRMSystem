<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/push_helpers.php';

/*
 * M5 プッシュ通知: 予定/フォロー/自動の一覧, 過去配信内容一覧 y 詳細 (gráficos y clientes por porción),
 * プッシュ集計 y su detalle con CSV.
 */
beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-11-27 10:00:00', 'Asia/Tokyo'));
    s4Login();
    pushSeed();
    Storage::fake('public');
});

/** Dos push enviados: 700 (puntos, con imagen y enlace) abierto por 101 a los 30 min; 701 sin abrir */
function pushSent(): void
{
    $at = Carbon::parse('2026-11-20 12:00:00', 'Asia/Tokyo')->getTimestamp();
    DB::table('push_master')->insert([
        ['cd' => 700, 'tb_shop_cd' => -1, 'title' => '冬のセール', 'message' => serialize(['本文<b>', 'foto.jpg']), 'pic_link' => serialize([1 => 'https://example.com/s']),
            'img_flg' => '1', 'wherestr' => "WHERE disp_flg = '1' AND cd IN (101, 102)", 'search_display' => '全員', 'disp_flg' => '1', 'touroku_date' => $at,
            'update_date' => $at, 'version' => 2, 'post_type' => '2', 'post_point' => 50, 'point_expiration_date' => $at + 86400, 'type_flg' => null],
        ['cd' => 701, 'tb_shop_cd' => 1, 'title' => '通常のお知らせ', 'message' => serialize(['こんにちは']), 'pic_link' => serialize([]),
            'img_flg' => '1', 'wherestr' => 'WHERE cd = 103', 'search_display' => 'テスト配信', 'disp_flg' => '1', 'touroku_date' => $at - 86400,
            'update_date' => $at, 'version' => 2, 'post_type' => '1', 'post_point' => null, 'point_expiration_date' => null, 'type_flg' => null],
    ]);
    DB::table('push_notifications')->insert([
        ['cd' => 1, 'type' => 'push', 'type_master_cd' => 700, 'tb_customer_cd' => 101, 'registration_id' => 'r1', 'touroku_date' => $at, 'open_cnt' => 2, 'open_date' => $at + 1800],
        ['cd' => 2, 'type' => 'push', 'type_master_cd' => 700, 'tb_customer_cd' => 102, 'registration_id' => 'r2', 'touroku_date' => $at, 'open_cnt' => null, 'open_date' => null],
        ['cd' => 3, 'type' => 'push', 'type_master_cd' => 701, 'tb_customer_cd' => 103, 'registration_id' => 'r3', 'touroku_date' => $at, 'open_cnt' => null, 'open_date' => null],
    ]);
    Storage::disk('public')->put('hp/uploads/c3/push/700/foto.jpg', 'x');
}

it('予定/フォロー/自動通知設定一覧: reglas activas y paradas de su tipo, con 停止/起動/修正 solo para master', function () {
    pushFollow(['cd' => 1, 'type_flg' => 'scheduled', 'title' => '予定A', 'send_parameter' => 'send_date=2026/12/01,point_expiration_date=', 'send_time' => '09:30',
        'next_send_date' => Carbon::parse('2026-12-01 09:30', 'Asia/Tokyo')->getTimestamp()]);
    pushFollow(['cd' => 2, 'type_flg' => 'scheduled', 'title' => '予定B', 'disp_flg' => '7']);
    pushFollow(['cd' => 3, 'type_flg' => 'scheduled', 'title' => '予定C 解除済', 'disp_flg' => '9']);
    pushFollow(['cd' => 4, 'type_flg' => 'auto', 'title' => '自動A', 'send_parameter' => '1<>01,03<>05,32']);
    pushFollow(['cd' => 5, 'type_flg' => 'follow', 'title' => 'フォローA']);

    $this->get('/system/category3/push/push_follow_list.php?type_flg=scheduled')
        ->assertRedirect(route('admin.promocion.push.follow-list').'?type_flg=scheduled');

    $this->get(route('admin.promocion.push.follow-list', ['type_flg' => 'scheduled']))
        ->assertOk()
        ->assertSee('<title>予定通知設定一覧 - ', false)
        ->assertSee('<h2 class="ui-card__title">予定通知設定一覧</h2>', false)
        ->assertSee('1件～2件目/2件中')
        ->assertSeeInOrder(['2026/12/01<br/>09:30', '予定A', '2026-12-01 09:30', '起動中', '停止する', '予定B', '停止中', '起動する'], false)
        ->assertSee(e(route('admin.promocion.push.create', ['type_flg' => 'scheduled', 'cd' => 1])), false)
        ->assertDontSee('予定C');

    $this->get(route('admin.promocion.push.follow-list', ['type_flg' => 'auto']))
        ->assertOk()->assertSee('<h2 class="ui-card__title">自動通知設定一覧</h2>', false)->assertSee('自動A')->assertSee('配信月：01月 03月　・　配信日：05日 月末')->assertDontSee('フォローA');
    $this->get(route('admin.promocion.push.follow-list', ['type_flg' => 'follow']))
        ->assertOk()->assertSee('<h2 class="ui-card__title">フォロー通知設定一覧</h2>', false)->assertSee('フォローA');
    $this->get(route('admin.promocion.push.follow-list', ['type_flg' => 'otro']))->assertNotFound();
});

it('予定通知設定一覧: un usuario de tienda solo ve las de su tienda y sin botones (el legacy no definía $kengenNo)', function () {
    DB::table('tb_staff')->insert(['cd' => 2, 'office_cd' => 1, 'shop_cd' => 1, 'login_id' => 'tienda', 'login_pass' => 'secreto2', 'name' => '店長', 'disp_flg' => '1']);
    pushFollow(['cd' => 1, 'type_flg' => 'scheduled', 'title' => 'Empresa', 'tb_shop_cd' => -1]);
    pushFollow(['cd' => 2, 'type_flg' => 'scheduled', 'title' => 'Tienda 1', 'tb_shop_cd' => 1]);
    $this->get('/system/logout.php');
    loginAs('tienda', 'secreto2');

    $this->get(route('admin.promocion.push.follow-list', ['type_flg' => 'scheduled']))
        ->assertOk()->assertSee('Tienda 1')->assertDontSee('Empresa')->assertDontSee('value="停止する"', false)->assertDontSee('修正する');
});

it('過去配信内容一覧: búsqueda, tipo, contadores de apertura y enlace al detalle', function () {
    pushSent();
    $this->get('/system/category3/push/push_past.php')->assertRedirect(route('admin.promocion.push.past'));

    $this->get(route('admin.promocion.push.past'))
        ->assertOk()
        ->assertSee('<title>過去配信内容一覧一覧 - ', false)
        ->assertSee('<h2 class="ui-card__title">過去配信検索</h2>', false)
        ->assertSee('1件～2件目/2件中')
        ->assertSeeInOrder(['700', 'title="ポイントチケット配信"', '2026年11月20日 12:00:00', '冬のセール', '50%', '総配信数:2', '閲覧のべ人数:2', '閲覧実人数:1', '701', '通常のお知らせ', '0%'], false)
        ->assertSee(route('admin.promocion.push.show').'?pushcd=700', false);

    $this->post(route('admin.promocion.push.past'), ['texto' => '通常'])->assertSee('通常のお知らせ')->assertDontSee('冬のセール');
    $this->post(route('admin.promocion.push.past'), ['point_add_flg' => '1'])->assertSee('冬のセール')->assertDontSee('通常のお知らせ');
    $this->post(route('admin.promocion.push.past'), ['etc_flg' => '1'])->assertSee('通常のお知らせ')->assertDontSee('冬のセール');
    $this->post(route('admin.promocion.push.past'), ['from_year' => '2026', 'from_month' => '11', 'from_day' => '20'])
        ->assertSee('冬のセール')->assertDontSee('通常のお知らせ');
    // Orden por 総配信数 (desc): 700 (2) antes que 701 (1); por 閲覧実人数 igual
    $this->post(route('admin.promocion.push.past'), ['sort_value' => 'total_send'])->assertSeeInOrder(['冬のセール', '通常のお知らせ']);
    $this->get(route('admin.promocion.push.past', ['sort_value' => 'opne_rate']))->assertOk()->assertSeeInOrder(['冬のセール', '通常のお知らせ']);
});

it('過去プッシュ配信詳細: datos, bloques con imagen y enlace, gráficos y clientes por porción', function () {
    pushSent();
    $url = route('admin.promocion.push.show', ['pushcd' => 700, 'page' => 1]);

    $this->get($url)
        ->assertOk()
        ->assertSee('<h2 class="ui-card__title">過去プッシュ配信詳細</h2>', false)
        ->assertSee('ポイントチケット配信')
        ->assertSee('50ポイント')
        ->assertSee('本文&lt;b&gt;', false)
        ->assertSee('<a href="https://example.com/s" target="_blank"><img width="100%" style="max-width:320px" src="/hp/uploads/c3/push/700/foto.jpg" ></a>', false)
        ->assertSee('テスト株式会社')
        ->assertSee('2026年11月20日 12:00:00')
        ->assertSee('時間別集計')
        ->assertSee('性別集計')
        ->assertSee('年代別集計')
        ->assertSee('"label":"1時間以内","index":"+1 hour"', false)
        ->assertSee('job_index', false);

    // Porciones: 1時間以内 (101), 未読 (102), 男性 (101), ocupación 会社員 (101), 30～39歳 (101)
    $this->get($url.'&calc_index=%2B1+hour')->assertSee('<h2 class="ui-card__title">集計グラフ - 時間別集計 - 1時間以内</h2>', false)->assertSee('山田太郎')->assertDontSee('佐藤花子');
    $this->get($url.'&calc_index=')->assertSee('時間別集計 - 未読')->assertSee('佐藤花子')->assertDontSee('山田太郎');
    $this->get($url.'&sex_index=man')->assertSee('性別集計 - 男性')->assertSee('山田太郎');
    $this->get($url.'&job_index='.urlencode('会社員'))->assertSee('職業集計 - 会社員')->assertSee('山田太郎');
    $this->get($url.'&age_index=30')->assertSee('年代集計 - 30～39歳')->assertSee('山田太郎')->assertSee('is-num">36</td>', false);

    $this->get(route('admin.promocion.push.show', ['pushcd' => 999]))->assertNotFound();
    $this->get('/system/category3/push/push_past_shousai.php?pushcd=700')->assertRedirect(route('admin.promocion.push.show').'?pushcd=700');
});

it('プッシュ集計 y su detalle: contadores, 会員件数 del wherestr y CSV de los destinatarios', function () {
    pushSent();
    $this->get('/system/category3/push/push_history.php')->assertRedirect(route('admin.promocion.push.history'));

    $this->get(route('admin.promocion.push.history'))
        ->assertOk()
        ->assertSee('<h2 class="ui-card__title">プッシュ集計</h2>', false)
        ->assertSeeInOrder(['11月20日', '金', '12:00', '全員', '冬のセール', '本文&lt;b&gt;', '/hp/uploads/c3/push/700/foto.jpg', 'is-num">2</td>', '>2</a>', '>1</a>', 'is-num">1</td>', 'is-num">50.0</td>',
            '11月19日', '木', '通常のお知らせ'], false);

    $detail = route('admin.promocion.push.history.show', ['list_page' => 1, 'list_kensu' => 20, 'master_cd' => 700, 'type' => 'haishin']);
    $this->get($detail)->assertOk()->assertSee('<h2 class="ui-card__title">プッシュ集計 - 詳細</h2>', false)->assertSee('山田太郎')->assertSee('佐藤花子')->assertSee('2025年04月01日');
    $this->get(route('admin.promocion.push.history.show', ['master_cd' => 700, 'type' => 'eturan']))->assertSee('山田太郎')->assertDontSee('佐藤花子');

    $csv = $this->get($detail.'&csv_print=1')->assertOk();
    expect($csv->headers->get('content-disposition'))->toContain('attachment')
        ->and(mb_convert_encoding($csv->streamedContent(), 'UTF-8', 'SJIS-win'))
        ->toContain("顧客名,電話番号,登録店舗,年齢,性別,職業,会員登録日\n")
        ->toContain('山田太郎,0311112222,本店,36,男性,会社員,2025年04月01日');
});

/** Empleado de la tienda 1 que no es master (sin tb_kengen: todos los permisos) y una tienda 2, con su sesión */
function pushTiendaStaff(): void
{
    DB::table('tb_shop')->insertOrIgnore(['cd' => 2, 'master_cd' => 1, 'kaishamei' => '支店', 'disp_flg' => '1']);
    DB::table('tb_staff')->insert(['cd' => 2, 'office_cd' => 1, 'shop_cd' => 1, 'login_id' => 'tienda1', 'login_pass' => 'secreto2', 'name' => '店長', 'disp_flg' => '1']);
    test()->get('/system/logout.php');
    loginAs('tienda1', 'secreto2');
}

// Revisión cruzada de S5 (Doc/qa/revision-cruzada-promocion.md), hallazgos #1 y #2: movidas aquí desde
// tests/Feature/Operaciones/RevisionCruzada/PromocionTest.php al arreglarlas.

it('revisión cruzada #1: quien no es master no para, arranca ni anula una regla de push (停止/起動/解除 son solo del master)', function () {
    pushFollow(['cd' => 61, 'type_flg' => 'follow', 'tb_shop_cd' => -1]);
    pushTiendaStaff();

    foreach (['停止', '起動', '解除'] as $st) {
        $this->post(route('legacy.promocion.push.ajax-status'), ['cd' => '61', 'st' => $st])->assertForbidden();
    }

    expect(DB::table('push_follow_master')->where('cd', 61)->value('disp_flg'))->toBe('1');
});

it('revisión cruzada #1: quien no es master no abre ni reescribe el texto o los puntos de una regla de push', function () {
    \Illuminate\Support\Facades\Http::fake();
    pushFollow(['cd' => 60, 'type_flg' => 'auto', 'tb_shop_cd' => -1, 'send_parameter' => '2<>1,3', 'send_time' => '08:00']);
    pushTiendaStaff();

    $this->get(route('admin.promocion.push.create', ['type_flg' => 'auto', 'cd' => 60]))
        ->assertRedirect(route('admin.promocion.push.follow-list', ['type_flg' => 'auto']));
    $this->post(route('legacy.promocion.push.ajax-save'), [
        'act' => 'sendPush', 'type_flg' => 'auto', 'cd' => '60', 'sendParameter' => '2<>1,3', 'send_hour' => '09', 'send_min' => '00',
        'post_type' => '2', 'post_point' => '500', 'title' => '改ざん', 'contents' => ['偽のお知らせ'], 'registeredFlg' => ['0'], 'send_push' => 'send',
    ])->assertForbidden();

    expect(DB::table('push_follow_master')->where('cd', 60)->value('title'))->toBe('定期のお知らせ');
});

it('revisión cruzada #2: push_past_shousai con data_type=mailmaga no abre un envío de メール de otra tienda; sí el de la suya', function () {
    $mail = fn (int $cd, string $shop, string $title) => ['cd' => $cd, '店id' => $shop, '登録者' => $shop, 'タイトル' => $title, 'pc内容' => '本文',
        '配信日時' => '2026/12/01 09:30:00', '配信日' => '2026/12/01', '配信時間' => '09:30:00', '配信状況' => '2', 'type_flg' => '',
        '受付メールアドレス' => 'なし', '振分配信' => '', '振分条件' => '', 'search_display' => '全員', '配信総数' => 1, '画像有無' => '0',
        '画像名大' => '', '投稿日時' => '2026/11/30 10:00:00', 'disp_flg' => ''];
    DB::table('mailmag_master')->insert([$mail(21, '2', '支店だけの話'), $mail(22, '1', '本店の話')]);
    pushTiendaStaff();

    $this->get(route('admin.promocion.push.show', ['pushcd' => 21, 'data_type' => 'mailmaga']))
        ->assertNotFound()->assertDontSee('支店だけの話');
    $this->get(route('admin.promocion.push.show', ['pushcd' => 22, 'data_type' => 'mailmaga']))
        ->assertOk()->assertSee('本店の話');
});
