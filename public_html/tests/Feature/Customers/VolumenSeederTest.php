<?php

require_once __DIR__ . '/../Reservations/helpers.php';

use Database\Seeders\Volumen\VolumenSeeder;
use Illuminate\Support\Facades\DB;

// Datos de volumen (fase de endurecimiento, Tarea B): a escala pequeña, mismas reglas que con 50.000 socios

beforeEach(function () {
    reservasLogin(); // tienda 1, master (cd 1) y 山田 (cd 10)
    VolumenSeeder::$factor = 0.004; // 200 socios, 80 reservas
});

afterEach(fn () => VolumenSeeder::$factor = 1.0);

it('siembra tiendas, socios, visitas con venta, puntos y reservas sin duplicar', function () {
    $this->seed(VolumenSeeder::class);

    // 4 tiendas activas con 4 empleados (sin el master) cada una
    $shops = DB::table('tb_shop')->where('disp_flg', '1')->pluck('cd');
    expect($shops)->toHaveCount(4);
    foreach ($shops as $shop) {
        expect(DB::table('tb_staff')->where('shop_cd', $shop)->where('disp_flg', '1')->where('login_id', '<>', 'master')->count())->toBe(4);
    }

    $customers = DB::table('tb_customer')->where('email1', 'like', 'vol%@example.com')->count();
    $visits = DB::table('tb_raiten_rireki')->count();
    expect($customers)->toBe(200)
        ->and(DB::table('tb_customer')->distinct()->count('cd'))->toBe(200)
        ->and($visits)->toBeGreaterThan(1000);

    // Cada visita con su venta (合計 = kaikei de la ポイント si la tiene) y ~60 % con ポイント
    $totals = DB::table('tb_customer_sub')->where('tb_search_cate_cd', -1)->where('tb_search_form_cd', -5)->count();
    $points = DB::table('tb_raiten_rireki')->whereNotNull('tb_point_log_cd')->count();
    expect($totals)->toBe($visits)
        ->and($points)->toBe(DB::table('tb_point_log')->count())
        ->and($points / $visits)->toBeGreaterThan(0.5)->toBeLessThan(0.7);

    $visit = DB::table('tb_raiten_rireki as r')->join('tb_point_log as p', 'p.cd', '=', 'r.tb_point_log_cd')
        ->orderBy('r.cd')->first(['r.user_cd', 'r.raiten_time', 'p.kaikei']);
    $saleTotal = DB::table('tb_customer_sub')->where('tb_customer_cd', $visit->user_cd)->where('tb_search_form_cd', -5)
        ->where('touroku_date', (string) ($visit->raiten_time + 3600))->value('float_data');
    expect((int) $saleTotal)->toBe((int) $visit->kaikei);

    // Reservas en franjas propias, sin pisarse dentro de la franja
    expect(DB::table('tb_yoyaku')->count())->toBe(80);
    $overlaps = DB::table('tb_yoyaku as a')->join('tb_yoyaku as b', function ($j) {
        $j->on('a.tb_yoyaku_uketsuke_day_cd', '=', 'b.tb_yoyaku_uketsuke_day_cd')->whereColumn('a.cd', '<', 'b.cd')
            ->whereColumn('a.start_time', '<', 'b.end_time')->whereColumn('b.start_time', '<', 'a.end_time');
    })->count();
    expect($overlaps)->toBe(0)
        ->and(DB::table('tb_yoyaku_uketsuke_day')->select('tb_staff_cd', 'moushikomi_date')->groupBy('tb_staff_cd', 'moushikomi_date')
            ->havingRaw('count(*) > 1')->count())->toBe(0);

    // Segunda ejecución: no duplica
    $this->seed(VolumenSeeder::class);
    expect(DB::table('tb_customer')->count())->toBe(200)
        ->and(DB::table('tb_raiten_rireki')->count())->toBe($visits)
        ->and(DB::table('tb_yoyaku')->count())->toBe(80);
});
