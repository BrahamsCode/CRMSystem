<?php

namespace App\Http\Controllers\Admin\Operaciones;

use App\Http\Controllers\Controller;
use App\Models\Operaciones\BelongPost;
use App\Models\Operaciones\EmploymentSystem;
use App\Models\Operaciones\Information;
use App\Models\Operaciones\OfficialPosition;
use App\Models\Shop;
use App\Models\Staff;
use App\Support\LegacyText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * インフォメーション管理 (information.php, information_register.php, information_delete_register.php).
 * Texto como get_form2() del legacy: LegacyText::input() al guardar y {!! !!} al pintar.
 */
class InformationController extends Controller
{
    public const LIST_LIMIT = 10;

    public function index(Request $request): View
    {
        $staff = $request->user('admin');
        $isMaster = $staff->isMaster();

        // El master ve todos; el resto, los de su tienda y los de 全店舗
        $list = Information::query()->latestFirst()->limit(self::LIST_LIMIT);
        if (! $isMaster) {
            $list->visibleForShop($staff->shop_cd);
        }

        $shops = Shop::query()->where('disp_flg', '<>', '9')->orderBy('cd')->pluck('kaishamei', 'cd');

        return view('admin.operaciones.information.index', [
            'information' => $request->filled('cd') ? $this->editable($staff)->find((int) $request->query('cd')) : null,
            'informations' => $list->get(),
            'shopNames' => $shops,
            'shopOptions' => $isMaster ? $shops : $shops->only([$staff->shop_cd]),
            'isMaster' => $isMaster,
            'currentShop' => $staff->shop,
            'employmentSystems' => EmploymentSystem::orderBy('cd')->pluck('employmentsystem')->all(),
            'belongPosts' => BelongPost::orderBy('cd')->pluck('belongpost')->all(),
            'officialPositions' => OfficialPosition::orderBy('cd')->pluck('officialposition')->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Information::create($this->attributes($request) + ['disp_flg' => Information::ACTIVE_FLAG]);

        return to_route('admin.operaciones.information.index');
    }

    public function update(Request $request, int $cd): RedirectResponse
    {
        $this->editable($request->user('admin'))->findOrFail($cd)->update($this->attributes($request));

        return to_route('admin.operaciones.information.index');
    }

    /** information_delete_register.php: disp_flg = '9' */
    public function destroy(Request $request, int $cd): RedirectResponse
    {
        $this->editable($request->user('admin'))->find($cd)?->delete();

        return to_route('admin.operaciones.information.index');
    }

    /**
     * Lo que puede modificar: el master, todo; el resto, solo los de su tienda (el legacy solo les daba 修正/削除
     * en esas filas: los de 全店舗 «修正・削除は管理者のみ», y los de otra tienda ni se listan).
     */
    private function editable(Staff $staff): Builder
    {
        return Information::query()->when(! $staff->isMaster(), fn (Builder $q) => $q->where('shop_cd', $staff->shop_cd));
    }

    /** Columnas como information_register.php; cargos separados por espacio, shop_cd vacío = NULL (全店舗) */
    private function attributes(Request $request): array
    {
        $text = fn (string $key) => LegacyText::input($request->input($key));
        $positions = $request->input('officialposition');
        $positions = is_array($positions)
            ? implode(' ', array_map(fn ($p) => LegacyText::input($p), $positions))
            : '';
        // El legacy solo daba el selector al master; al resto, un hidden con su tienda (session shop_cd)
        $shopCd = $request->user('admin')->isMaster() ? $request->input('shop_cd') : $request->user('admin')->shop_cd;

        return [
            'shop_cd' => is_scalar($shopCd) && $shopCd !== '' ? (int) $shopCd : null,
            'comment' => $text('comment'),
            'belongpost' => $text('belongpost'),
            'employmentsystem' => $text('employmentsystem'),
            'officialposition' => $positions,
            'staff_name' => $text('staff_name'),
        ];
    }
}
