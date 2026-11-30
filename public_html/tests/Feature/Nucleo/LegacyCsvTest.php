<?php

use App\Support\LegacyCsv;
use Illuminate\Support\Facades\DB;

// LegacyCsv (CSV en SJIS-win por bloques) y conexión `signage`

it('arma líneas con comillas como el legacy', function () {
    expect(LegacyCsv::line(['a', 'b"c', 1]))->toBe("\"a\",\"b\"\"c\",\"1\"\r\n")
        ->and(LegacyCsv::line(['a', 'b,c', 'd'], ['quote' => 'minimal']))->toBe("a,\"b,c\",d\r\n")
        ->and(LegacyCsv::line(['a', 'b'], ['quote' => 'none', 'eol' => "\n"]))->toBe("a,b\n");
});

it('descarga en SJIS-win por bloques con la cabecera del legacy', function () {
    $response = LegacyCsv::download('顧客.csv', fn () => (function () {
        foreach (range(1, 3) as $i) {
            yield [$i, "顧客{$i}", '①'];
        }
    })(), header: ['ID', '名前', '記号'], options: ['chunk' => 2]);

    ob_start();
    $response->sendContent();
    $body = ob_get_clean();

    // con el charset real del cuerpo: sin él, Symfony añadía charset=utf-8 al enviar (prepare)
    $response->prepare(\Illuminate\Http\Request::create('/'));
    expect($response->headers->get('Content-Type'))->toBe('text/x-csv; charset=Shift_JIS')
        ->and($response->headers->get('Content-Disposition'))->toContain('attachment')
        ->and(mb_convert_encoding($body, 'UTF-8', 'SJIS-win'))
        ->toBe("\"ID\",\"名前\",\"記号\"\r\n\"1\",\"顧客1\",\"①\"\r\n\"2\",\"顧客2\",\"①\"\r\n\"3\",\"顧客3\",\"①\"\r\n");
});

it('la conexión signage usa la BD principal y el esquema signage si no hay DB_SIGNAGE_*', function () {
    $signage = config('database.connections.signage');

    expect($signage['driver'])->toBe('pgsql')
        ->and($signage['database'])->toBe(config('database.connections.pgsql.database'))
        ->and($signage['search_path'])->toBe('signage');

    expect(DB::connection('signage')->selectOne('show search_path')->search_path)->toBe('signage');
});

it('en pruebas paralelas la conexión signage sigue a la BD del proceso, salvo que tenga BD propia', function () {
    config([
        'database.connections.pgsql.database' => 'crm_testing_test_3',
        'database.connections.signage.database' => 'crm_testing',
        'database.connections.beacon.database' => 'beacon_propia',
    ]);

    \App\Providers\NucleoServiceProvider::followParallelDatabase('signage', '3');
    \App\Providers\NucleoServiceProvider::followParallelDatabase('beacon', '3');

    expect(config('database.connections.signage.database'))->toBe('crm_testing_test_3')
        ->and(config('database.connections.beacon.database'))->toBe('beacon_propia');

    // Sin token (suite en serie) no cambia nada
    config(['database.connections.signage.database' => 'crm_testing']);
    \App\Providers\NucleoServiceProvider::followParallelDatabase('signage', '');
    expect(config('database.connections.signage.database'))->toBe('crm_testing');
});

it('un content_type text/* sin charset recibe Shift_JIS; los demás quedan igual', function () {
    expect(LegacyCsv::contentType('text/csv'))->toBe('text/csv; charset=Shift_JIS')
        ->and(LegacyCsv::contentType('text/x-csv; charset=Shift_JIS'))->toBe('text/x-csv; charset=Shift_JIS')
        ->and(LegacyCsv::contentType('application/octet-stream'))->toBe('application/octet-stream');

    $response = LegacyCsv::download('a.csv', [[1]], options: ['content_type' => 'text/csv']);
    $response->prepare(\Illuminate\Http\Request::create('/'));
    expect($response->headers->get('Content-Type'))->toBe('text/csv; charset=Shift_JIS');
});
