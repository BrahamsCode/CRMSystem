<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/../helpers.php';
require_once __DIR__.'/../../Promotions/push_helpers.php';

/*
 * Revisión cruzada de seguridad de 販売促進管理 (S5, 2026-11-30): Doc/qa/revision-cruzada-promocion.md.
 * Cada prueba describe el comportamiento CORRECTO y hoy falla. Van saltadas para no romper la suite: el dueño
 * (S2 o S4) quita el skip al arreglar su fila. Para ver que fallan: poner REVISION_CRUZADA_PENDIENTE a false.
 */
const REVISION_CRUZADA_PENDIENTE = true;

/** Dos tiendas y un empleado de la tienda 1 que no es master (sin tb_kengen: todos los permisos), con sesión */
function revisionDosTiendas(): void
{
    seedNucleo();
    DB::table('tb_shop')->insert(['cd' => 2, 'master_cd' => 1, 'kaishamei' => '支店', 'disp_flg' => '1']);
    staffUser(2, ['office_cd' => 1, 'shop_cd' => 1, 'login_id' => 'tienda1', 'login_pass' => 'secreto2', 'name' => '店長']);
}

// ── プッシュ通知 (S4) ────────────────────────────────────────────────────────────

it('#1 プッシュ: quien no es master no para, arranca ni anula una regla de push (停止/起動/修正 son solo del master)', function () {
    revisionDosTiendas();
    pushSeed();
    pushFollow(['cd' => 61, 'type_flg' => 'follow', 'tb_shop_cd' => -1]);
    loginAs('tienda1', 'secreto2');

    $this->post(route('legacy.promocion.push.ajax-status'), ['cd' => '61', 'st' => '解除']);

    expect(DB::table('push_follow_master')->where('cd', 61)->value('disp_flg'))->toBe('1');
})->skip(REVISION_CRUZADA_PENDIENTE, 'Hallazgo #1 abierto (S4): PushAjaxController::status sin comprobar master');

it('#1 プッシュ: quien no es master no reescribe el texto ni los puntos de una regla de push del master', function () {
    revisionDosTiendas();
    pushSeed();
    Storage::fake('public');
    Http::fake();
    pushFollow(['cd' => 60, 'type_flg' => 'auto', 'tb_shop_cd' => -1, 'send_parameter' => '2<>1,3', 'send_time' => '08:00']);
    loginAs('tienda1', 'secreto2');

    $this->post(route('legacy.promocion.push.ajax-save'), [
        'act' => 'sendPush', 'type_flg' => 'auto', 'cd' => '60', 'sendParameter' => '2<>1,3', 'send_hour' => '09', 'send_min' => '00',
        'post_type' => '2', 'post_point' => '500', 'title' => '改ざん', 'contents' => ['偽のお知らせ'], 'registeredFlg' => ['0'], 'send_push' => 'send',
    ]);

    expect(DB::table('push_follow_master')->where('cd', 60)->value('title'))->toBe('定期のお知らせ');
})->skip(REVISION_CRUZADA_PENDIENTE, 'Hallazgo #1 abierto (S4): PushRegistrar::save edita cualquier push_follow_master');

it('#2 プッシュ配信履歴: data_type=mailmaga no abre el detalle (ni los socios) de un envío de otra tienda', function () {
    revisionDosTiendas();
    pushSeed();
    DB::table('mailmag_master')->insert(['cd' => 21, '店id' => '2', '登録者' => '2', 'タイトル' => '支店だけの話', 'pc内容' => '本文',
        '配信日時' => '2026/12/01 09:30:00', '配信日' => '2026/12/01', '配信時間' => '09:30:00', '配信状況' => '2', 'type_flg' => '',
        '受付メールアドレス' => 'なし', '振分配信' => '', '振分条件' => '', 'search_display' => '全員', '配信総数' => 1, '画像有無' => '0',
        '画像名大' => '', '投稿日時' => '2026/11/30 10:00:00', 'disp_flg' => '']);
    loginAs('tienda1', 'secreto2');

    $response = $this->get(route('admin.promocion.push.show', ['pushcd' => 21, 'data_type' => 'mailmaga']));

    expect($response->getStatusCode())->toBeIn([403, 404])
        ->and($response->getContent())->not->toContain('支店だけの話');
})->skip(REVISION_CRUZADA_PENDIENTE, 'Hallazgo #2 abierto (S4): PushPastController::show sin StaffContext::canSeeMail');

// ── スタンプ (S2) ───────────────────────────────────────────────────────────────

it('#3 スタンプ発行ルール: quien no es master no edita, borra ni oculta reglas de otra tienda', function () {
    revisionDosTiendas();
    DB::table('tb_stamp_rules')->insert(['cd' => 5, 'tb_shop_cd' => 2, 'type_flg' => '1', 'start_time' => 0, 'end_time' => 1200,
        'stamp_count' => 2, 'hyouji_flg' => '1', 'update_date' => 100]);
    loginAs('tienda1', 'secreto2');

    $this->post(route('admin.promocion.stamps.rules.edit'), ['act' => 'up', 'cd' => '5', 'tb_shop_cd' => '2', 'type_flg' => '1',
        'start_time' => '0', 'end_time' => '2400', 'stamp_count' => '99']);
    $this->post(route('admin.promocion.stamps.rules.index'), ['update_hyouji_flg' => 'update', 'update_cd' => ['5']]);
    $this->post(route('admin.promocion.stamps.rules.destroy'), ['cd' => '5']);

    $rule = DB::table('tb_stamp_rules')->where('cd', 5)->first();
    expect($rule)->not->toBeNull()
        ->and((int) $rule->stamp_count)->toBe(2)
        ->and($rule->hyouji_flg)->toBe('1');
})->skip(REVISION_CRUZADA_PENDIENTE, 'Hallazgo #3 abierto (S2): StampRuleController sin limitar por tienda');

it('#4 スタンプ仕様: quien no es master no cambia los ajustes que solo ve el master (還元 de otras tiendas, 間隔 ajeno)', function () {
    revisionDosTiendas();
    DB::table('tb_stamp_config')->insert([
        ['cd' => 1, 'tb_shop_cd' => 1, 'limit_flg' => '3600', 'stamp_max' => 20, 'touroku_bonus' => 2],
        ['cd' => 2, 'tb_shop_cd' => 2, 'limit_flg' => '3600', 'stamp_max' => null, 'touroku_bonus' => null],
    ]);
    DB::table('tb_shop')->where('cd', 2)->update(['stamp_percentage_genkin' => 100, 'stamp_percentage_card' => 100]);
    loginAs('tienda1', 'secreto2');

    $this->post(route('admin.promocion.stamps.config.update'), ['act' => 'change_stamp_settings', 'stamp_settings' => [['2', '1', '1']]]);
    $this->post(route('admin.promocion.stamps.config.update'), ['act' => 'up', 'kankaku' => ['1' => '3600', '2' => '0'],
        'stamp_max' => '20', 'touroku_bonus' => '2']);

    expect((float) DB::table('tb_shop')->where('cd', 2)->value('stamp_percentage_genkin'))->toBe(100.0)
        ->and(DB::table('tb_stamp_config')->where('tb_shop_cd', 2)->value('limit_flg'))->toBe('3600');
})->skip(REVISION_CRUZADA_PENDIENTE, 'Hallazgo #4 abierto (S2): StampConfigController::update aplica cualquier act');

it('#5 スタンプ仕様: guardar el 間隔 de su tienda (quien no es master) no pone a 0 el máximo ni el bonus de registro', function () {
    revisionDosTiendas();
    DB::table('tb_stamp_config')->insert(['cd' => 1, 'tb_shop_cd' => 1, 'limit_flg' => '3600', 'stamp_max' => 20, 'touroku_bonus' => 2]);
    loginAs('tienda1', 'secreto2');

    // Lo que manda el formulario a quien no es master: solo su 間隔 (stamp_max y touroku_bonus están en el bloque @if ($isMaster))
    $this->post(route('admin.promocion.stamps.config.update'), ['act' => 'up', 'anchor_id' => 'form1', 'kankaku' => ['1' => '1800']]);

    $config = DB::table('tb_stamp_config')->where('tb_shop_cd', 1)->first();
    expect($config->limit_flg)->toBe('1800')
        ->and((int) $config->stamp_max)->toBe(20)
        ->and((int) $config->touroku_bonus)->toBe(2);
})->skip(REVISION_CRUZADA_PENDIENTE, 'Hallazgo #5 abierto (S2): updateBehaviour escribe stamp_max/touroku_bonus aunque no lleguen (heredado)');

it('#6 クーポンお知らせ: quien no es master no lee ni guarda la configuración de otra tienda', function () {
    revisionDosTiendas();
    DB::table('tb_mycoupon_master')->insert(['cd' => 9, 'tb_shop_cd' => 2, 'title' => '支店クーポン', 'comment' => '', 'coupon_kubun' => '2',
        'disp_flg' => '1', 'hyouji_flg' => '1', 'limit_flg' => '1', 'time_limit' => '', 'shouhi_point' => 1]);
    loginAs('tienda1', 'secreto2');

    $this->post(route('admin.promocion.stamps.oshirase.store'), ['tb_shop_cd' => '2', 'stamp_count' => '5', 'naiyou' => '他店', 'coupon_master' => '9', 'hyouji_flg' => '1']);

    expect(DB::table('tb_stamp_oshirase_coupon')->where('tb_shop_cd', 2)->exists())->toBeFalse();
})->skip(REVISION_CRUZADA_PENDIENTE, 'Hallazgo #6 abierto (S2): StampOshiraseController acepta cualquier tb_shop_cd');
