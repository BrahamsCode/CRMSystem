{{--
	過去配信内容一覧 — legacy: system/category3/push/push_past.php → category3/inc/push_list.php
	Variables: $filters, $sort, $rows (push_master), $counts [cd => {total, nobe, opened}], $kensu, $page, $maxrows,
	  $minYear, $maxYear, $activeAc
	UI moderna (paso 1): x-ui.card/table/pager; se conservan last_search, form_search, #kensu_act, #sort_type, #sort_value (kensuSet).
--}}
@php
	$pageTitle = '過去配信内容一覧';
	$from = ($page - 1) * $kensu;
	$pastUrl = route('admin.promocion.push.past');
	[$fy, $fm, $fd] = $filters['fromParts'];
	[$ty, $tm, $td] = $filters['toParts'];
	// $search_str del legacy (+ ポイント付与 / その他の配信, que el legacy perdía al paginar)
	$search = array_filter([
		'from' => $fy !== '' ? "$fy/$fm/$fd" : '',
		'to' => $ty !== '' ? "$ty/$tm/$td" : '',
		'texto' => $filters['texto'],
		'point_add_flg' => $filters['point_add_flg'] ? '1' : '',
		'etc_flg' => $filters['etc_flg'] ? '1' : '',
	], fn ($v) => $v !== '') + ['sort_type' => 'DESC', 'sort_value' => $sort];
	$options = function (int $min, int $max, string $selected) {
		$html = '';
		for ($i = $min; $i <= $max; $i++) {
			$html .= '<option value="' . $i . '"' . ($selected !== '' && (int) $selected === $i ? ' selected="selected"' : '') . '>' . $i . '</option>';
		}
		return $html;
	};
@endphp
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', $pageTitle . '一覧 - ' . $siteName)

@section('css')
<style>
.pp-dates { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
.pp-dates .ui-select { width: auto; }
</style>
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$("{{ $activeAc }}").accordion('option', 'active', 0);
	window.scroll(0,0);
});

//表示件数の制御
function kensuSet(parts){
	document.last_search.sort_type.value = $("#sort_type").val();
	document.last_search.sort_value.value = $("#sort_value").val();
	document.last_search.kensu.value = $("#kensu_act").val();
	document.last_search.submit();
}
</script>
@endsection

@section('content')
<form method="post" name="last_search" id="last_search" class="displayNone" action="{{ $pastUrl }}">
	<input type="hidden" name="from_year" value="{{ $fy }}" />
	<input type="hidden" name="from_month" value="{{ $fm }}" />
	<input type="hidden" name="from_day" value="{{ $fd }}" />
	<input type="hidden" name="to_year" value="{{ $ty }}" />
	<input type="hidden" name="to_month" value="{{ $tm }}" />
	<input type="hidden" name="to_day" value="{{ $td }}" />
	<input type="hidden" name="texto" value="{{ $filters['texto'] }}" />
	@if ($filters['point_add_flg'])<input type="hidden" name="point_add_flg" value="1" />@endif
	@if ($filters['etc_flg'])<input type="hidden" name="etc_flg" value="1" />@endif
	<input type="hidden" name="kensu" value="{{ $kensu }}" />
	<input type="hidden" name="sort_type" value="DESC" />
	<input type="hidden" name="sort_value" value="{{ $sort }}" />
	<input type="hidden" name="page" value="{{ $page }}" />
</form>

<x-ui.card title="過去配信検索">
	<form method="post" name="form_search" id="form_search" class="form" action="{{ $pastUrl }}">
	<div class="flex flex-wrap items-end gap-4">
		<x-ui.field label="配信日時" class="mb-0">
		<div class="pp-dates">
			<select name="from_year" id="from_year" class="ui-select" aria-label="開始 年"><option value="">&nbsp;</option>{!! $options($minYear, $maxYear, $fy) !!}</select>年
			<select name="from_month" id="from_month" class="ui-select" aria-label="開始 月"><option value="">&nbsp;</option>{!! $options(1, 12, $fm) !!}</select>月
			<select name="from_day" id="from_day" class="ui-select" aria-label="開始 日"><option value="">&nbsp;</option>{!! $options(1, 31, $fd) !!}</select>日
			<span class="px-1">～</span>
			<select name="to_year" id="to_year" class="ui-select" aria-label="終了 年"><option value="">&nbsp;</option>{!! $options($minYear, $maxYear, $ty) !!}</select>年
			<select name="to_month" id="to_month" class="ui-select" aria-label="終了 月"><option value="">&nbsp;</option>{!! $options(1, 12, $tm) !!}</select>月
			<select name="to_day" id="to_day" class="ui-select" aria-label="終了 日"><option value="">&nbsp;</option>{!! $options(1, 31, $td) !!}</select>日
		</div>
		</x-ui.field>
		<x-ui.field label="キーワード" for="texto" class="mb-0 min-w-[220px] flex-1">
			<input type="text" name="texto" id="texto" class="ui-input" value="{{ $filters['texto'] }}" />
			<div class="mt-2 flex flex-wrap gap-4">
				<x-ui.checkbox id="point_add_flg" name="point_add_flg" value="1" :checked="(bool) $filters['point_add_flg']">ポイント付与</x-ui.checkbox>
				<x-ui.checkbox id="etc_flg" name="etc_flg" value="1" :checked="(bool) $filters['etc_flg']">その他の配信</x-ui.checkbox>
			</div>
		</x-ui.field>
		<x-ui.button variant="primary" type="submit" name="act" value="検索する" icon="search">検索する</x-ui.button>
	</div>
	<input type="hidden" name="kensu" value="{{ $kensu }}" />
	</form>
</x-ui.card>

@if ($rows->isNotEmpty())
<x-ui.card :title="$pageTitle" :description="($from + 1) . '件～' . min($from + $kensu, $maxrows) . '件目/' . $maxrows . '件中'" flush>
<x-slot:actions>
	<label for="kensu_act" class="text-[13px] text-muted">表示件数</label>
	<select name="kensu_act" id="kensu_act" class="selectBox ui-select w-auto" onchange="kensuSet(this)">@include('admin.promocion.push._kensu')</select>
	<input type="hidden" name="sort_type" id="sort_type" value="DESC">
	<select name="sort_value" id="sort_value" class="ui-select w-auto" onchange="kensuSet(this)" aria-label="並び順">
		@foreach (\App\Services\Promotions\PushReport::SORTS as $key => $label)
			<option value="{{ $key }}" @selected($key === $sort)>{{ $label }}</option>
		@endforeach
	</select>
</x-slot:actions>
<x-ui.table>
<x-slot:head>
	<tr>
	<th scope="col">ID</th>
	<th scope="col">配信日時</th>
	<th scope="col">タイトル</th>
	<th scope="col">抽出条件</th>
	<th scope="col" class="is-num">クリックカウント率<br><small class="font-normal">(ｸﾘｯｸｶｳﾝﾄ/総配信数)</small></th>
	<th scope="col"><span class="sr-only">詳細</span></th>
	</tr>
</x-slot:head>
@foreach ($rows as $row)
	@php
		$display = (string) $row->search_display;
		if (mb_strwidth($display) > 50) $display = mb_strimwidth($display, 0, 50) . '...';
		$c = $counts[$row->cd] ?? null;
		$rate = $c && $c->opened && $c->total ? (int) ceil($c->opened / $c->total * 100) : 0;
	@endphp
	<tr>
	<td class="whitespace-nowrap text-muted">{{ $row->cd }}@if ((int) $row->post_type === 2) <x-ui.badge variant="warning" title="ポイントチケット配信">P</x-ui.badge>@endif</td>
	<td class="whitespace-nowrap">{{ \Illuminate\Support\Carbon::createFromTimestamp((int) $row->touroku_date, \App\Services\Promotions\LegacyTime::ZONE)->format('Y年m月d日 H:i:s') }}@if ((string) $row->img_flg === '1') <span class="text-muted" title="画像"><x-ui.icon name="layers" :size="14" /><span class="sr-only">画像</span></span>@endif</td>
	<td class="font-semibold">{{ $row->title }}</td>
	<td class="text-[13px] text-muted">{{ $display }}</td>
	<td class="is-num"><span class="text-[16px] font-bold">{{ $rate }}%</span><br><div class="text-[12px] text-muted">総配信数:{{ $c->total ?? '' }}<br>閲覧のべ人数:{{ $c->nobe ?? '' }}<br>閲覧実人数:{{ $c->opened ?? '' }}<br></div></td>
	<td><x-ui.button size="sm" :href="route('admin.promocion.push.show') . '?' . http_build_query(['pushcd' => $row->cd, 'page' => $page] + $search + ['kensu' => $kensu])">詳細</x-ui.button></td>
	</tr>
@endforeach
</x-ui.table>
<x-slot:footer>
@include('admin.promocion.push._pager', ['url' => $pastUrl, 'params' => $search])
</x-slot:footer>
</x-ui.card>
@else
<x-ui.card :title="$pageTitle"><x-ui.empty icon="inbox" title="現在過去配信はありません" /></x-ui.card>
@endif
@endsection
