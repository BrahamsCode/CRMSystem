<?php

use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../Operaciones/helpers.php';

/*
 * スタンプ (F5, S2): hallazgos #3–#6 de la revisión cruzada de S5 (Doc/qa/revision-cruzada-promocion.md), arreglados.
 * Pruebas movidas desde tests/Feature/Operaciones/RevisionCruzada/PromocionTest.php sin el skip.
 */

/** Dos tiendas y un empleado de la tienda 1 que no es master (sin tb_kengen: todos los permisos) */
function stampDosTiendas(): void
{
    seedNucleo();
    DB::table('tb_shop')->insert(['cd' => 2, 'master_cd' => 1, 'kaishamei' => '支店', 'disp_flg' => '1']);
    staffUser(2, ['office_cd' => 1, 'shop_cd' => 1, 'login_id' => 'tienda1', 'login_pass' => 'secreto2', 'name' => '店長']);
}

it('#3 スタンプ発行ルール: quien no es master no edita, borra ni oculta reglas de otra tienda', function () {
    stampDosTiendas();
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
});

it('#4 スタンプ仕様: quien no es master no cambia los ajustes que solo ve el master (還元 de otras tiendas, 間隔 ajeno)', function () {
    stampDosTiendas();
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
});

it('#5 スタンプ仕様: guardar el 間隔 de su tienda (quien no es master) no pone a 0 el máximo ni el bonus de registro', function () {
    stampDosTiendas();
    DB::table('tb_stamp_config')->insert(['cd' => 1, 'tb_shop_cd' => 1, 'limit_flg' => '3600', 'stamp_max' => 20, 'touroku_bonus' => 2]);
    loginAs('tienda1', 'secreto2');

    // Lo que manda el formulario a quien no es master: solo su 間隔 (stamp_max y touroku_bonus están en el bloque @if ($isMaster))
    $this->post(route('admin.promocion.stamps.config.update'), ['act' => 'up', 'anchor_id' => 'form1', 'kankaku' => ['1' => '1800']]);

    $config = DB::table('tb_stamp_config')->where('tb_shop_cd', 1)->first();
    expect($config->limit_flg)->toBe('1800')
        ->and((int) $config->stamp_max)->toBe(20)
        ->and((int) $config->touroku_bonus)->toBe(2);
});

it('#6 クーポンお知らせ: quien no es master no lee ni guarda la configuración de otra tienda', function () {
    stampDosTiendas();
    DB::table('tb_mycoupon_master')->insert(['cd' => 9, 'tb_shop_cd' => 2, 'title' => '支店クーポン', 'comment' => '', 'coupon_kubun' => '2',
        'disp_flg' => '1', 'hyouji_flg' => '1', 'limit_flg' => '1', 'time_limit' => '', 'shouhi_point' => 1]);
    loginAs('tienda1', 'secreto2');

    $this->post(route('admin.promocion.stamps.oshirase.store'), ['tb_shop_cd' => '2', 'stamp_count' => '5', 'naiyou' => '他店', 'coupon_master' => '9', 'hyouji_flg' => '1']);

    expect(DB::table('tb_stamp_oshirase_coupon')->where('tb_shop_cd', 2)->exists())->toBeFalse();
});
