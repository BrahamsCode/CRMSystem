<?php

use App\Services\Operaciones\LegacyMonth;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../helpers.php';

/*
 * Revisión cruzada de seguridad de clientes, reservas, ventas y 勤怠一覧 (S5, 2026-11-30):
 * Doc/qa/revision-cruzada-clientes.md. Cada prueba describe el comportamiento que se propone y hoy falla.
 * Van saltadas: #1 es contrato (solo documentar); #2-#4 los decide S2. Para ver que fallan: poner
 * REVISION_CRUZADA_CLIENTES_PENDIENTE a false.
 */
const REVISION_CRUZADA_CLIENTES_PENDIENTE = true;

/** Tiendas 1 y 2, un empleado no master de la tienda 1 (u5) y uno de la tienda 2 (cd 20) con 勤怠 del 10/2/2026 */
function revisionWorking(): void
{
    seedOperaciones();
    DB::table('tb_base_system_child')->insert(['cd' => 51, 'tb_base_system_cd' => 5, 'system_name' => '勤怠管理', 'system_flg' => '1', 'rank' => 2]);
    DB::table('tb_shop')->insert(['cd' => 2, 'master_cd' => 1, 'kaishamei' => '支店', 'disp_flg' => '1']);
    staffUser(5, ['shop_cd' => 1, 'name' => '本店さん']);
    DB::table('tb_staff')->insert(['cd' => 20, 'shop_cd' => 2, 'id' => 'S020', 'name' => '支店の田中', 'disp_flg' => '1', 'touroku_date' => '2026-01-01 00:00:00']);
    $at = fn (int $h) => (string) CarbonImmutable::create(2026, 2, 10, $h, 0, 0, LegacyMonth::TIMEZONE)->getTimestamp();
    DB::table('tb_work_time')->insert(['cd' => 1, 'shop_cd' => 2, 'staff_cd' => 20, 'syukkinbi' => LegacyMonth::of(2026, 2)->epoch(),
        'syukkin_time_10' => $at(9), 'taikin_time_10' => $at(18), 'syukkin_flg_10' => '出勤', 'syukkin_kubun_10' => '退社']);
    loginAs('u5', 'p');
}

// ── r/ y reserve/ (contrato) ────────────────────────────────────────────────────

it('#1 r/: el token de マイコレ no se puede calcular conociendo solo el cd del socio', function () {
    seedNucleo();
    DB::table('admin_master')->where('cd', 1)->update(['application_use_flg' => '1']);
    // Como CustomerRegistrationService::uniqueCd + touroku_date del mismo time(): los 10 primeros dígitos del cd
    $time = 1764000000;
    $cd = (int) ($time.'001'.'123456');
    DB::table('tb_customer')->insert(['cd' => $cd, 'id' => 'K1', 'name' => '山田花子', 'email1' => 'hanako@example.com', 'tel' => '09011112222',
        'tb_shop_cd' => 1, 'disp_flg' => '1', 'touroku_kubun' => '2', 'touroku_date' => (string) $time]);

    // Quien ve el cd (p. ej. en ?customer_cd= de appview) arma el token sin más datos
    $token = md5($cd.':'.substr((string) $cd, 0, 10));
    $this->get('/r/index.php?token='.$token);

    expect(session('mobile.user_cd'))->toBeNull();
})->skip(REVISION_CRUZADA_CLIENTES_PENDIENTE, 'Hallazgo #1 (S2, contrato): solo documentar; el token lo genera la app');

// ── 勤怠一覧 (W1/W2 de S2) ─────────────────────────────────────────────────────

it('#2 勤怠一覧: quien no es master no ve la lista del día de otra tienda cambiando shop_cd', function () {
    revisionWorking();

    $this->get('/admin/operaciones/working/day?shop_cd=2&dd=2026/2/10')->assertDontSee('支店の田中');
})->skip(REVISION_CRUZADA_CLIENTES_PENDIENTE, 'Hallazgo #2 abierto (S2): WorkingController::dayList sin limitar la tienda');

it('#3 勤怠 CSV: quien no es master no descarga el 勤怠 de otra tienda (ni de todas, sin shop_cd)', function () {
    revisionWorking();

    $csv = fn (array $q) => mb_convert_encoding($this->get('/admin/operaciones/working/csv?'.http_build_query($q))->streamedContent(), 'UTF-8', 'SJIS-win');

    expect($csv(['shop_cd' => '2', 'dd' => '2026/2/10']))->not->toContain('支店の田中')
        ->and($csv(['dd' => '2026/2/10']))->not->toContain('支店の田中');
})->skip(REVISION_CRUZADA_CLIENTES_PENDIENTE, 'Hallazgo #3 abierto (S2): WorkingSummaryController::csv sin limitar la tienda');

it('#4 勤怠情報: quien no es master no cambia las horas de un empleado de otra tienda', function () {
    revisionWorking();
    $before = DB::table('tb_work_time')->where('cd', 1)->value('syukkin_time_10');

    $this->post('/admin/operaciones/working/update?dd=2026/2/10&scd=20&sh=12&sm=00&th=13&tm=00&sf=出勤&sk=退社');

    expect(DB::table('tb_work_time')->where('cd', 1)->value('syukkin_time_10'))->toBe($before);
})->skip(REVISION_CRUZADA_CLIENTES_PENDIENTE, 'Hallazgo #4 abierto (S2): WorkingController::update/change sin limitar la tienda');
