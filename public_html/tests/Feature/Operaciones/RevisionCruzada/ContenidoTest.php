<?php

use App\Models\Terminales\SignageDisplay;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../../Terminales/helpers.php';

/*
 * Revisión cruzada de seguridad de contenido, terminales y señalización (S5, 2026-11-30):
 * Doc/qa/revision-cruzada-contenido.md. Cada prueba describe el comportamiento que se propone y hoy falla.
 * Van saltadas: #1 es contrato del reproductor (solo si Japón decide cerrarlo) y #2, una propuesta.
 * Para ver que fallan: poner REVISION_CRUZADA_CONTENIDO_PENDIENTE a false.
 */
const REVISION_CRUZADA_CONTENIDO_PENDIENTE = true;

it('#1 digitalsignage: una petición anónima al sondeo de マイクーポン no consume los cupones en cola de impresión', function () {
    DB::table('tb_shop')->insert(['cd' => 1, 'kaishamei' => '本店', 'disp_flg' => '1']);
    DB::table('tb_mycoupon_master')->insert(['cd' => 71, 'tb_shop_cd' => 1, 'title' => '来店ありがとう', 'comment' => '', 'attention' => '',
        'coupon_kubun' => '8', 'limit_flg' => '1', 'disp_flg' => '1', 'hyouji_flg' => '1', 'update_date' => '1']);
    DB::table('tb_mycoupon_print')->insert(['cd' => 1, 'tb_shop_cd' => 1, 'tb_customer_cd' => 5, 'touroku_date' => '1764200000']);
    DB::table('tb_mycoupon')->insert(['cd' => 500, 'tb_mycoupon_master_cd' => 71, 'tb_shop_cd' => 1, 'tb_customer_cd' => 5,
        'time_limit' => (string) Carbon::create(2026, 12, 31, 12, 0, 0, 'Asia/Tokyo')->getTimestamp(), 'print_flg' => '1']);

    // Sin sesión ni identificación del reproductor: basta conocer el shop_cd y mandar un kanshi_time viejo
    $this->get('/digitalsignage/ajax_kaiin_mycoupon_print_crawl.php?shop_cd=1&KaiinMycouponPrint_kanshi_time=0');

    expect(DB::table('tb_mycoupon')->where('cd', 500)->exists())->toBeTrue();
})->skip(REVISION_CRUZADA_CONTENIDO_PENDIENTE, 'Hallazgo #1 (S4, contrato): solo si Japón decide autenticar el reproductor');

it('#2 電子看板: el ▲▼ no cambia el orden con un GET (sin token CSRF)', function () {
    s4Login();
    foreach ([51 => 1, 52 => 2] as $cd => $rank) {
        SignageDisplay::create(['cd' => $cd, 'tb_shop_cd' => 1, 'name' => "D{$cd}", 'disp_flg' => '1', 'rank' => $rank, 'update_date' => '1000']);
    }

    // Un enlace en otra web que el personal abre con la sesión iniciada
    $this->get(route('admin.terminales.signage-displays.sort', ['thisCd' => 52, 'thisRow' => 2, 'kind' => 'up']));

    expect(SignageDisplay::query()->orderBy('rank')->pluck('cd')->all())->toBe([51, 52]);
})->skip(REVISION_CRUZADA_CONTENIDO_PENDIENTE, 'Hallazgo #2 (S4 y S5, propuesta): ▲▼ por POST con CSRF');
