<?php

namespace App\Http\Controllers\Admin\Nucleo;

use App\Http\Controllers\Controller;
use App\Models\BaseSystem;
use App\Models\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

/**
 * Portadas de los módulos (system/category<N>/index.php): imagen coverN.gif y el menú lateral del módulo.
 * 顧客管理 y 販売促進管理 añaden los contadores de socios (inc/entry_counter.php). category9 redirige a su
 * agenda (yoyaku/time_table.php), como el legacy. La de category0 es Base\IndexController.
 */
class CategoryTopController extends Controller
{
    /** Clave de config/menu de cada categoría */
    public const MENUS = [1 => 'clientes', 3 => 'promocion', 5 => 'operaciones', 6 => 'mypage', 7 => 'terminales'];

    public function show(int $category): View
    {
        $systemName = (string) BaseSystem::query()->where('cd', $category)->where('system_flg', '1')->value('system_name');

        return view('admin.nucleo.category-top', [
            'category' => $category,
            'menuKey' => self::MENUS[$category],
            'systemName' => $systemName,
            // category3/index.php fija el sufijo del título; el resto usa el nombre del sitio
            'titleSuffix' => $category === 3 ? '-総合業務管理システム-' : null,
            'counter' => in_array($category, [1, 3], true) ? $this->entryCounter(auth('admin')->user()) : null,
        ]);
    }

    /** category9/index.php: a la agenda; la del módulo de reservas si ya está migrada, si no la URL del legacy */
    public function reservations(): RedirectResponse
    {
        return redirect(Route::has('admin.reservas.timetable') ? route('admin.reservas.timetable') : '/system/category9/yoyaku/time_table.php');
    }

    /**
     * inc/entry_counter.php: socios (touroku_kubun = 2) en total, del mes y del día; los que no son master solo
     * cuentan su tienda. `del1` = 退会済 (disp_flg 0), `del2` = 不達 (mailmaga_flg 9).
     * Los 9 números salen de una sola pasada por tb_customer (count FILTER), no de 9 count(*) (endurecimiento, tarea B).
     */
    private function entryCounter(?Staff $staff): array
    {
        $shopCd = $staff && ! $staff->isMaster() ? (int) session('shop_cd', $staff->shop_cd) : null;
        // fechas epoch en texto: las no numéricas o vacías no entran en el mes ni en el día
        $epoch = fn (string $column) => "(CASE WHEN {$column} ~ '^[0-9]+$' THEN {$column}::bigint END)";

        $now = Carbon::now();
        $periods = ['all' => null, 'month' => $now->copy()->startOfMonth(), 'day' => $now->copy()->startOfDay()];
        $select = [];
        $bindings = [];
        foreach ($periods as $key => $from) {
            $since = fn (string $column) => $from === null ? '' : ' AND ' . $epoch($column) . ' >= ?';
            $select[] = "count(*) FILTER (WHERE disp_flg = '1'" . $since('touroku_date') . ") AS {$key}_add";
            $select[] = "count(*) FILTER (WHERE disp_flg = '0'" . $since('update_date') . ") AS {$key}_del1";
            $select[] = "count(*) FILTER (WHERE disp_flg = '1' AND mailmaga_flg = '9'" . $since('update_date') . ") AS {$key}_del2";
            if ($from !== null) {
                array_push($bindings, $from->timestamp, $from->timestamp, $from->timestamp);
            }
        }
        $row = (array) DB::table('tb_customer')->selectRaw(implode(', ', $select), $bindings)
            ->where('touroku_kubun', '2')
            ->when($shopCd !== null, fn ($q) => $q->where('tb_shop_cd', $shopCd))
            ->first();

        $counts = [];
        foreach ($periods as $key => $from) {
            $counts[$key] = [
                'from' => $from?->format('Y/m/d'),
                'add' => (int) $row["{$key}_add"],
                'del1' => (int) $row["{$key}_del1"],
                'del2' => (int) $row["{$key}_del2"],
            ];
        }

        return ['counts' => $counts, 'shopQuery' => $shopCd !== null ? '&tb_shop_cd=' . $shopCd : '', 'now' => $now];
    }
}
