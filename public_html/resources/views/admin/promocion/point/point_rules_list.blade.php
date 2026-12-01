{{--
	ポイント発行ルール一覧 — legacy: system/category3/point/point_rules_list.php
	Variables: $rules, $total, $page, $kensu, $from, $shopNames
	El borrado del legacy era un enlace GET; aquí el mismo enlace envía un formulario POST (CSRF).
	UI moderna (paso 1): x-ui.card/button/pager y ui-table por tienda; mismos form_cnt (kensuSet), update_hyouji_flg,
	delete_form (deleteRule) y la ayuda del pie.
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', 'ポイント発行ルール一覧' . ' - ' . $siteName)

@php
	use App\Http\Controllers\Admin\Promotions\PointRuleController as Rules;

	$hour = fn ($v) => (string) $v === '0' ? '0:00' : substr((string) $v, 0, -2) . ':00';
	$ruleText = function ($r) use ($hour) {
		return match ((string) $r->type_flg) {
			'1' => '毎日&nbsp;' . e($hour($r->start_time)) . '時 から ' . e($hour($r->end_time)) . '時 まで',
			'2' => '毎週' . e(Rules::DOW[$r->day_of_week] ?? '') . '曜日&nbsp;' . e($hour($r->start_time)) . '時 から ' . e($hour($r->end_time)) . '時 まで',
			'3' => date('Y年m月d日 H:i時', (int) $r->start_time) . ' から ' . date('Y年m月d日 H:i時', (int) $r->end_time) . ' まで',
			'4' => '毎月&nbsp;' . ((int) $r->start_time === 32 ? '末' : e($r->start_time)) . '日',
			'5' => date('Y年m月d日', (int) $r->start_time) . ' 終日',
			default => '',
		};
	};
	$shopName = fn ($cd) => (int) $cd === -1 ? '全店舗' : ($shopNames[$cd] ?? '');
	$listUrl = route('admin.promocion.points.rules.index');
@endphp

@section('css')
<style>
.rl-shop { margin: 16px 20px 8px; font-weight: 700; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.rl-table { table-layout: fixed; min-width: 760px; }
.rl-table th:nth-child(1) { width: 3em; } .rl-table th:nth-child(2) { width: 14%; } .rl-table th:nth-child(3) { width: 9em; }
.rl-table th:nth-child(5) { width: 7em; } .rl-table th:nth-child(6) { width: 4em; } .rl-table th:nth-child(7) { width: 10em; }
.rl-clamp span { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; overflow-wrap: anywhere; }
.rl-help ol { width: auto !important; max-width: 16em; border-color: var(--crm-line-strong) !important; border-radius: var(--crm-radius-ctl); }
</style>
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac13").accordion('option', 'active', 0);
	window.scroll(0,0);
});

// 表示件数
function kensuSet(parts){
	location=parts.options[parts.selectedIndex].value;
}

function submitChk2 () {
	return confirm ( "削除してもよろしいですか？\n\n削除しない場合は[キャンセル]ボタンを押して下さい");
}

function deleteRule(cd) {
	if (!submitChk2()) return false;
	var f = document.getElementById('delete_form');
	f.cd.value = cd;
	f.submit();
	return false;
}
</script>
@endsection

@section('content')
<x-ui.card title="ポイント発行ルール一覧" flush>
<x-slot:actions>
<x-ui.button variant="primary" size="sm" :href="route('admin.promocion.points.rules.create')" icon="plus">ポイント発行ルール新規追加</x-ui.button>
</x-slot:actions>

@if ($total > 0)
<div id="form" class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
<p class="m-0 text-[13px] text-muted">{{ $from + 1 }}件～{{ min($from + $kensu, $total) }}件目/{{ $total }}件中</p>
<form method="post" name="form_cnt" id="form_cnt" class="form" action="{{ $listUrl }}">
@csrf
<p class="maxListLength m-0 flex items-center gap-2"><label for="kensu_act" class="text-[13px] text-muted">表示件数</label>
<select name="kensu_act" id="kensu_act" class="selectBox ui-select w-auto" onchange="kensuSet(this)">
@for ($srow = 10; $srow < 60; $srow += 10)
<option value="?kensu={{ $srow }}&page={{ $page }}"@if ($srow === $kensu) selected @endif>{{ $srow }}</option>
@endfor
</select>
</p>
</form>
</div>

<div class="form">

<form name="update_hyouji_flg" method="post" action="{{ $listUrl }}">
@csrf

<div class="flex flex-wrap items-start justify-between gap-3 px-5 pb-3">
<p class="m-0 text-[13px]">※ポイント発行ルールは<strong class="text-accent-fg">リストの上位にあるものほど優先</strong>されます。<br />
※具体的な内訳は下部を参照してください。</p>
<x-ui.button size="sm" type="submit" value="表示情報を更新" icon="check">表示情報を更新</x-ui.button>
</div>

@foreach ($rules as $i => $rule)
	@if ($i === 0 || (string) $rules[$i - 1]->tb_shop_cd !== (string) $rule->tb_shop_cd)
		@if ($i > 0)
</tbody></table></div>
		@endif
<h3 class="h3Title rl-shop" title="{{ $shopName($rule->tb_shop_cd) }}">{{ $shopName($rule->tb_shop_cd) }}のポイントルール</h3>
<div class="ui-table-wrap"><table class="ui-table rl-table">
<thead>
  <tr>
    <th scope="col"><span class="sr-only">No.</span></th>
    <th scope="col">店舗</th>
    <th scope="col">区分</th>
    <th scope="col">ルール</th>
    <th scope="col">発行ポイント</th>
    <th scope="col">適用</th>
    <th scope="col">修正・削除</th>
  </tr>
</thead><tbody>
	@endif
  <tr>
    <td class="text-muted">{{ $from + 1 + $i }}</td>
    <td class="rl-clamp"><span title="{{ $shopName($rule->tb_shop_cd) }}">{{ $shopName($rule->tb_shop_cd) }}</span></td>
    <td class="whitespace-nowrap">{{ Rules::TYPES[(int) $rule->type_flg] ?? '' }}</td>
    <td><span class="font-semibold">{!! $ruleText($rule) !!}</span></td>
    <td class="is-num whitespace-nowrap">{{ $rule->point_count }}倍</td>
    <td>
	<input type="checkbox" name="hyouji_flg_array[{{ $rule->cd }}]" aria-label="適用" @if ((string) $rule->hyouji_flg !== '9') checked @endif />
	<input type="hidden" name="update_cd[]" value="{{ $rule->cd }}" />
    </td>
    <td>
	<div class="flex gap-1">
	<x-ui.button size="sm" :href="route('admin.promocion.points.rules.edit', ['cd' => $rule->cd, 'kensu' => $kensu, 'page' => $page])" icon="pencil">修正</x-ui.button>
	<x-ui.button size="sm" variant="danger" href="#" onclick="return deleteRule({{ $rule->cd }});">削除</x-ui.button>
	</div>
	</td>
  </tr>
	@if ($loop->last)
</tbody></table></div>
	@endif
@endforeach

<div class="flex justify-end px-5 py-3">
<x-ui.button size="sm" type="submit" value="表示情報を更新" icon="check">表示情報を更新</x-ui.button>
</div>

<input type="hidden" name="kensu" id="kensu" value="{{ $kensu }}" />
<input type="hidden" name="page" id="page" value="{{ $page }}" />
<input type="hidden" name="update_hyouji_flg" id="update_hyouji_flg" value="update" />
</form>

<form method="post" id="delete_form" action="{{ route('admin.promocion.points.rules.destroy') }}" style="display:none;">
@csrf
<input type="hidden" name="cd" value="" />
<input type="hidden" name="kensu" value="{{ $kensu }}" />
<input type="hidden" name="page" value="{{ $page }}" />
</form>

</div>

<div class="rl-help border-t border-line px-5 py-4 text-[13px]">
@include('admin.promocion.point.inc.point_rules_help')
</div>

@else
<x-ui.empty icon="inbox" title="該当する情報がみつかりません。">
<x-ui.button :href="route('admin.promocion.points.rules.create')" icon="plus">⇒新規追加する</x-ui.button>
</x-ui.empty>
@endif

@if ($kensu && $total > $kensu)
<x-slot:footer><x-ui.pager :page="(int) $page" :last="(int) ceil($total / $kensu)" :url="fn ($l) => $listUrl . '?&page=' . $l . '&kensu=' . $kensu" class="m-0" /></x-slot:footer>
@endif
</x-ui.card>
@endsection
