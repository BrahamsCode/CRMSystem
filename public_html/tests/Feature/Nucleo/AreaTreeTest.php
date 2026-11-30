<?php

use App\Services\Nucleo\AreaTree;
use App\Support\LegacyHtml;
use Illuminate\Support\Facades\DB;

/*
 * Árbol de エリア en una sola consulta a tb_area (endurecimiento, tarea B; antes 2 consultas por área).
 * Las funciones de referencia son el algoritmo SQL anterior, copiado aquí para comparar el HTML.
 */

/** Áreas con casos raros: anidadas, ocultas (flg), borradas (9), disp_flg NULL, pid 0/NULL/negativo, empates de row_lis */
function sembrarAreasRaras(): void
{
    $a = fn (int $cd, ?int $pid, int $row, ?string $disp = '1', ?string $flg = '1') => [
        'cd' => $cd, 'pid' => $pid, 'name' => "エリア{$cd}<b>", 'row_lis' => $row, 'disp_flg' => $disp, 'flg' => $flg,
    ];
    DB::table('tb_area')->insert([
        $a(1, null, 2), $a(2, 0, 1), $a(3, -1, 3),
        $a(10, 1, 1), $a(11, 1, 2), $a(12, 1, 3, '9'), $a(13, 1, 4, null), $a(14, 1, 5, '1', '0'), $a(15, 1, 6, '1', null),
        $a(20, 10, 1), $a(21, 10, 1), $a(22, 12, 1), $a(23, 14, 1),
        $a(30, 2, 1, '9'), $a(31, 30, 1),
        $a(40, 99, 1),
    ]);
    DB::table('tb_shop')->insert([
        ['cd' => 1, 'kaishamei' => '本店', 'area_cd' => 20, 'disp_flg' => '1'],
        ['cd' => 2, 'kaishamei' => '隠れ', 'area_cd' => 14, 'disp_flg' => '1'],
        ['cd' => 3, 'kaishamei' => 'NULL', 'area_cd' => 13, 'disp_flg' => '1'],
        ['cd' => 4, 'kaishamei' => 'なし', 'area_cd' => 0, 'disp_flg' => '1'],
        ['cd' => 5, 'kaishamei' => '幽霊', 'area_cd' => 777, 'disp_flg' => '1'],
        ['cd' => 6, 'kaishamei' => 'flgNULL', 'area_cd' => 15, 'disp_flg' => '1'],
    ]);
}

/** Algoritmo anterior de LegacyHtml::areaOptions (SQL por nivel) */
function areaOptionsAntes(mixed $selected = null, int $pid = 0, int $level = 0): string
{
    $level++;
    $areas = DB::table('tb_area')->where('disp_flg', '<>', '9')->where('flg', '1')
        ->when($pid, fn ($q) => $q->where('pid', $pid), fn ($q) => $q->where(fn ($w) => $w->whereNull('pid')->orWhere('pid', '<', 1)))
        ->orderBy('row_lis')->orderBy('cd')->get();
    $html = '';
    foreach ($areas as $area) {
        $sel = (string) $selected !== '' && (string) $selected === (string) $area->cd ? ' selected' : '';
        $html .= '<option value="' . $area->cd . '"' . $sel . '>' . str_repeat('&emsp;', $level - 1) . ($level > 1 ? '└ ' : '') . e($area->name) . '</option>';
        if (DB::table('tb_area')->where('pid', $area->cd)->exists()) {
            $html .= areaOptionsAntes($selected, (int) $area->cd, $level);
        }
    }

    return $html;
}

/** Algoritmo anterior de AreaTree::dtreeJs */
function dtreeAntes(?string $url, string $areaCd = '', int $pid = 0): string
{
    $areas = DB::table('tb_area')->where('disp_flg', '<>', '9')->where('flg', '1')
        ->when($pid, fn ($q) => $q->where('pid', $pid), fn ($q) => $q->where(fn ($w) => $w->whereNull('pid')->orWhere('pid', '<', 1)))
        ->orderBy('row_lis')->orderBy('cd')->get();
    $js = '';
    foreach ($areas as $area) {
        $name = json_encode((string) $area->name, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
        $js .= $url === null
            ? "d.add({$area->cd}, {$pid},{$name},'javascript: void(0);');"
            : "d.add({$area->cd}, {$pid},{$name},'{$url}?pid={$area->cd}&category_cd=&area_cd=" . e($areaCd) . "','javascript: void(0);');";
        if (DB::table('tb_area')->where('pid', $area->cd)->exists()) {
            $js .= dtreeAntes($url, $areaCd, (int) $area->cd);
        }
    }

    return $js;
}

it('las opciones y el árbol dTree salen iguales que con el SQL por nivel, en una sola consulta', function () {
    sembrarAreasRaras();

    DB::enableQueryLog();
    $options = (string) LegacyHtml::areaOptions(21);
    $dtree = (string) app(AreaTree::class)->dtreeJs('area.php', '7');
    $sinEnlace = (string) app(AreaTree::class)->dtreeJs(null);
    $consultas = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($options)->toBe(areaOptionsAntes(21))
        ->and($dtree)->toBe(dtreeAntes('area.php', '7'))
        ->and($sinEnlace)->toBe(dtreeAntes(null))
        ->and($consultas)->toBe(3) // una por árbol
        ->and($options)->toContain('<option value="21" selected>&emsp;&emsp;└ エリア21&lt;b&gt;</option>')
        ->and($options)->not->toContain('value="12"')  // borrada
        ->and($options)->not->toContain('value="13"')  // disp_flg NULL (fuera, como `<> '9'` en SQL)
        ->and($options)->not->toContain('value="14"')  // oculta
        ->and($options)->not->toContain('value="40"'); // padre inexistente
});

it('las casillas de tiendas cuelgan del área visible y las de áreas ocultas o inexistentes van sin área', function () {
    sembrarAreasRaras();
    $shops = DB::table('tb_shop')->orderBy('cd')->get();

    DB::enableQueryLog();
    $html = (string) app(AreaTree::class)->checkUi($shops, ['1']);
    $consultas = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($consultas)->toBe(2) // tb_area una vez + tiendas sin área (join con tb_shop)
        ->and($html)->toContain('value="1"  checked')
        ->and($html)->toMatch('/data-area-code="20".*本店/s');

    // sin área: area_cd 0, oculta (flg 0), flg NULL y área inexistente; disp_flg NULL con flg 1 no cuenta como caída
    preg_match_all('/areaNonShopLabel.*?value="(\d+)"/s', $html, $m);
    expect($m[1])->toBe(['2', '4', '5', '6']);
});
