<?php

use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../Nucleo/helpers.php';

/*
 * Tarea B (Doc/qa/rendimiento-promocion.md): consultas por fila en las listas de promoción.
 */
it('pinta los títulos de los cupones de 過去クーポン配信 con una sola consulta', function () {
    seedNucleo();
    loginAs('master', 'secreto1');
    DB::table('tb_mycoupon_master')->insert(collect(range(1, 5))->map(fn ($cd) => ['cd' => $cd, 'tb_shop_cd' => 1, 'title' => "クーポン$cd", 'disp_flg' => '1'])->all());
    DB::table('mailmag_master')->insert(collect(range(1, 20))->map(fn ($cd) => [
        'cd' => $cd, '店id' => '1', '登録者' => '1', 'タイトル' => "T$cd", 'pc内容' => '本文', '配信日時' => '2026/11/'.sprintf('%02d', $cd).' 10:00:00',
        '配信日' => '2026/11/'.sprintf('%02d', $cd), '配信状況' => '2', 'type_flg' => 'coupon', 'type_data_cd' => $cd % 5 + 1, 'disp_flg' => '',
    ])->all());

    DB::enableQueryLog();
    $this->get(route('admin.promocion.coupons.mail.past'))->assertOk()->assertSee('クーポン1')->assertSee('クーポン5');

    expect(collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'tb_mycoupon_master'))->count())->toBe(1);
});
