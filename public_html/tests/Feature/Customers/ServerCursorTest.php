<?php

use App\Services\Customers\ServerCursor;
use Illuminate\Support\Facades\DB;

// Rendimiento S2: recorrido de consultas grandes con un cursor de servidor (CSV de clientes, ポイント履歴, 来店 CSV)

beforeEach(function () {
    DB::table('tb_point_log')->insert(array_map(fn ($n) => ['cd' => $n, 'tb_customer_cd' => 1, 'shouhi_point' => $n], range(1, 25)));
});

it('devuelve todas las filas en orden, por lotes, con una sola consulta principal', function () {
    DB::enableQueryLog();
    $cds = ServerCursor::rows(DB::table('tb_point_log')->where('shouhi_point', '>', 2)->orderByDesc('cd'), 10)
        ->map(fn ($r) => (int) $r->cd)->all();
    $log = collect(DB::getQueryLog())->pluck('query');
    DB::disableQueryLog();

    expect($cds)->toBe(range(25, 3))
        ->and($log->filter(fn ($q) => str_starts_with($q, 'DECLARE'))->count())->toBe(1)
        ->and($log->filter(fn ($q) => str_starts_with($q, 'FETCH 10'))->count())->toBe(3);
});

it('funciona dentro de una transacción abierta y se puede cortar a medias', function () {
    DB::transaction(function () {
        expect(ServerCursor::rows(DB::table('tb_point_log')->orderBy('cd'), 5)->take(7)->map(fn ($r) => (int) $r->cd)->all())
            ->toBe(range(1, 7));
        // La transacción de fuera sigue viva
        expect(DB::transactionLevel())->toBeGreaterThan(0);
    });

    // Cortado a medias sin transacción propia de fuera: la suya se cierra y la conexión queda libre
    ServerCursor::rows(DB::table('tb_point_log')->orderBy('cd'), 5)->take(3)->all();
    expect(DB::table('tb_point_log')->count())->toBe(25);
});
