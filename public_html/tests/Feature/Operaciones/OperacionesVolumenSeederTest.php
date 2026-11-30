<?php

use App\Models\Operaciones\StaffShift;
use App\Models\Operaciones\WorkTime;
use App\Services\Operaciones\LegacyMonth;
use Carbon\CarbonImmutable;
use Database\Seeders\Volumen\OperacionesVolumenSeeder;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/helpers.php';

// Volumen de 勤怠 y turnos para la tarea B (OperacionesVolumenSeeder), a escala pequeña

afterEach(fn () => OperacionesVolumenSeeder::$factor = 1.0);

it('siembra 勤怠 del terminal, タイムカード y turnos por lotes, y no repite', function () {
    seedOperaciones();
    DB::table('tb_shop')->insert(['cd' => 2, 'kaishamei' => '支店', 'disp_flg' => '1']);
    DB::table('tb_staff_shift_kind')->insert(['cd' => 3, 'name' => 'ホール', 'color' => '#f00', 'rank' => 1, 'disp_flg' => '1']);
    OperacionesVolumenSeeder::$factor = 0.04; // 1 empleado por tienda, 44 días

    $this->seed(OperacionesVolumenSeeder::class);

    $staff = DB::table('tb_staff')->where('login_id', 'like', 'volk%')->orderBy('cd')->get();
    expect($staff)->toHaveCount(2);
    $hiduke = DB::table('kintai_tb_hiduke')->count();
    $marks = DB::table('kintai_tb_kintai')->count();
    expect($hiduke)->toBeGreaterThan(20)->toBeLessThan(44 * 2)
        ->and($marks)->toBeGreaterThan($hiduke * 2)
        // Cada marca cuelga de una jornada del mismo empleado; los cd quedan reservados en hatuban
        ->and(DB::table('kintai_tb_kintai as k')->join('kintai_tb_hiduke as h', 'h.cd', '=', 'k.kintai_tb_hiduke_cd')
            ->whereColumn('h.tb_staff_cd', 'k.tb_staff_cd')->count())->toBe($marks)
        ->and((int) DB::table('hatuban')->where('koumoku', 'kintai_tb_kintai')->value('kazu'))->toBeGreaterThan((int) DB::table('kintai_tb_kintai')->max('cd'));

    // Filas mensuales legibles por los modelos
    $yesterday = CarbonImmutable::now(LegacyMonth::TIMEZONE)->subDays(2);
    $month = LegacyMonth::of($yesterday->year, $yesterday->month);
    $work = WorkTime::query()->where('staff_cd', $staff[0]->cd)->forMonth($month)->first();
    $shift = StaffShift::query()->where('staff_cd', $staff[0]->cd)->forMonth($month)->first();
    expect($work)->not->toBeNull()->and($shift)->not->toBeNull()
        ->and(DB::table('tb_work_time')->count())->toBe(DB::table('tb_staff_shift')->count());

    // Idempotente
    $this->seed(OperacionesVolumenSeeder::class);
    expect(DB::table('kintai_tb_hiduke')->count())->toBe($hiduke)
        ->and(DB::table('tb_staff')->where('login_id', 'like', 'volk%')->count())->toBe(2);

    // Las pantallas de 勤怠 leen lo sembrado
    loginAs('master', 'secreto1');
    $day = DB::table('kintai_tb_hiduke')->where('tb_staff_cd', $staff[0]->cd)->orderByDesc('hiduke')->value('hiduke');
    $date = CarbonImmutable::createFromTimestamp((int) $day, LegacyMonth::TIMEZONE);
    $this->get('/admin/operaciones/kintai?'.http_build_query(['shop' => '1', 'yy' => (string) $date->year, 'mm' => $date->format('m'), 'dd' => $date->format('d')]))
        ->assertOk()->assertSee('勤怠 1-1');
});
