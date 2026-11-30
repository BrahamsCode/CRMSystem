<?php

use App\Models\Customers\Customer;
use Illuminate\Support\Facades\DB;

// Índices aprobados por S0 tras la tarea B (migración 2026_12_01_000000_clientes_indices, database/sql/indices-produccion.sql)

it('la migración crea los índices de visitas por socio y del token de マイコレ', function () {
    $indexes = DB::table('pg_indexes')->whereIn('indexname', ['tb_raiten_rireki_user_cd_idx', 'tb_customer_token_md5_idx'])
        ->pluck('indexdef', 'indexname');

    expect($indexes)->toHaveCount(2)
        ->and($indexes['tb_customer_token_md5_idx'])->toContain('md5(')
        ->and($indexes['tb_raiten_rireki_user_cd_idx'])->toContain('(user_cd)');
});

it('la búsqueda del token de r/ usa el índice (misma expresión que Customer::TOKEN_EXPRESSION)', function () {
    DB::statement('SET enable_seqscan = off'); // con la tabla vacía el planificador elegiría leerla entera
    $plan = collect(DB::select('EXPLAIN SELECT cd FROM tb_customer WHERE '.Customer::TOKEN_EXPRESSION." = ? AND disp_flg = '1'", ['x']))
        ->map(fn ($row) => (string) array_values((array) $row)[0])->implode("\n");
    DB::statement('RESET enable_seqscan');

    expect($plan)->toContain('tb_customer_token_md5_idx');
});

it('el SQL de producción crea los mismos índices que la migración', function () {
    $sql = file_get_contents(database_path('sql/indices-produccion.sql'));

    expect($sql)->toContain('CREATE INDEX CONCURRENTLY IF NOT EXISTS tb_raiten_rireki_user_cd_idx ON tb_raiten_rireki (user_cd);')
        ->and($sql)->toContain('CREATE INDEX CONCURRENTLY IF NOT EXISTS tb_customer_token_md5_idx ON tb_customer ('.Customer::TOKEN_EXPRESSION.');');
});
