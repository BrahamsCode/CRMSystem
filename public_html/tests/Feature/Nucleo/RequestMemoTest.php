<?php

use App\Models\AdminMaster;
use App\Models\ContentsMaster;
use App\Services\Nucleo\RequestMemo;
use Illuminate\Support\Facades\DB;

require_once __DIR__ . '/helpers.php';

/*
 * Consultas fijas del layout y del menú (endurecimiento, Doc/qa/rendimiento-nucleo.md): admin_master y
 * contents_master se leen una vez por petición (RequestMemo) y cualquier escritura o ROLLBACK vacía el memo.
 */

beforeEach(fn () => seedNucleo());

/** Consultas de una petición GET */
function consultasDe(string $uri): array
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    test()->get($uri)->assertOk();
    $queries = array_column(DB::getQueryLog(), 'query');
    DB::disableQueryLog();

    return $queries;
}

it('el layout con el menú de 販売促進管理 no pasa de 8 consultas (antes ~31) y lee admin_master una vez', function () {
    loginAs('master', 'secreto1');
    consultasDe('/system/category3/index.php'); // calentamiento

    $queries = consultasDe('/system/category3/index.php');

    expect(count($queries))->toBeLessThanOrEqual(8)
        ->and(collect($queries)->filter(fn ($q) => str_contains($q, 'from "admin_master"'))->count())->toBeLessThanOrEqual(1);
});

it('un staff sin master tampoco pasa de 8 consultas en esa portada', function () {
    DB::table('tb_staff')->insert(['cd' => 2, 'office_cd' => 1, 'shop_cd' => 1, 'login_id' => 'tienda1', 'login_pass' => 'clave1', 'name' => '店員', 'disp_flg' => '1']);
    loginAs('tienda1', 'clave1');
    consultasDe('/system/category3/index.php');

    expect(count(consultasDe('/system/category3/index.php')))->toBeLessThanOrEqual(8);
});

it('una escritura en la misma petición vacía el memo: nunca se lee un valor viejo', function () {
    expect(AdminMaster::current()->seller_id)->toBe(2);
    DB::enableQueryLog();
    AdminMaster::current();
    expect(DB::getQueryLog())->toBe([]); // segunda lectura: del memo

    DB::table('admin_master')->where('cd', 1)->update(['seller_id' => 7]);
    expect(AdminMaster::current()->seller_id)->toBe(7);

    ContentsMaster::put('mycolle', 'app_layout_mode', '1');
    expect(ContentsMaster::text('mycolle', 'app_layout_mode'))->toBe('1');
    DB::table('contents_master')->where('category', 'mycolle')->update(['text_data' => '2']);
    expect(ContentsMaster::text('mycolle', 'app_layout_mode'))->toBe('2');
});

it('un ROLLBACK vacía el memo', function () {
    try {
        DB::transaction(function () {
            DB::table('admin_master')->where('cd', 1)->update(['seller_id' => 9]);
            expect(AdminMaster::current()->seller_id)->toBe(9);
            throw new RuntimeException('deshacer');
        });
    } catch (RuntimeException) {
    }

    expect(AdminMaster::current()->seller_id)->toBe(2);
});

it('cada llamada recibe su copia: modificar una no cambia la de los demás', function () {
    $a = AdminMaster::current();
    $a->seller_id = 99;

    expect(AdminMaster::current()->seller_id)->toBe(2);
});

it('distingue lecturas de escrituras', function () {
    expect(RequestMemo::isRead('select * from "admin_master"'))->toBeTrue()
        ->and(RequestMemo::isRead(' (select 1) union (select 2)'))->toBeTrue()
        ->and(RequestMemo::isRead('SELECT exists(select 1)'))->toBeTrue()
        ->and(RequestMemo::isRead('update "admin_master" set x = 1'))->toBeFalse()
        ->and(RequestMemo::isRead('with t as (update admin_master set x=1 returning *) select * from t'))->toBeFalse()
        ->and(RequestMemo::isRead('insert into contents_master …'))->toBeFalse()
        ->and(RequestMemo::isRead('LOCK TABLE tb_kengen'))->toBeFalse();
});
