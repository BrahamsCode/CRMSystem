{{--
	プッシュ集計 - 詳細 — legacy: system/category3/push/push_history_detail.php
	Variables: $rows (destinatarios), $kensu, $page, $maxrows, $query (list_page, list_kensu, master_cd, type), $activeAc
	UI moderna (paso 1): x-ui.card/table y _pager; se conservan form_kensu, #kensu_act y los formularios 一覧に戻る / CSV出力.
--}}
@php
	$pageTitle = 'プッシュ集計 - 詳細';
	$from = ($page - 1) * $kensu;
	$detailUrl = route('admin.promocion.push.history.show');
@endphp
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', $pageTitle . '一覧 - ' . $siteName)

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$("{{ $activeAc }}").accordion('option', 'active', 0);
	window.scroll(0,0);
});

//表示件数の制御 (el legacy llamaba a kensuSet sin definirla)
function kensuSet(parts){
	document.form_kensu.kensu.value = parts.value;
	document.form_kensu.submit();
}
</script>
@endsection

@section('content')
<form method="get" name="form_kensu" id="form_kensu" class="displayNone" action="{{ $detailUrl }}">
@foreach ($query as $name => $value)
<input type="hidden" name="{{ $name }}" value="{{ $value }}" />
@endforeach
<input type="hidden" name="kensu" value="{{ $kensu }}" />
<input type="hidden" name="page" value="{{ $page }}" />
</form>

<x-ui.card :title="$pageTitle" :description="$maxrows == 0 ? null : ($from + 1) . '件～' . min($from + $kensu, $maxrows) . '件目/' . $maxrows . '件中'" flush>
<x-slot:actions>
	<form action="{{ route('admin.promocion.push.history') }}" method="GET">
		<input type="hidden" name="page" value="{{ $query['list_page'] ?? '' }}">
		<input type="hidden" name="kensu" value="{{ $query['list_kensu'] ?? '' }}">
		<x-ui.button size="sm" type="submit" value="一覧に戻る" icon="chevron-left">一覧に戻る</x-ui.button>
	</form>
	<form action="{{ $detailUrl }}" method="GET">
		<input type="hidden" name="csv_print" value="1">
		<input type="hidden" name="list_page" value="{{ $query['list_page'] ?? '' }}">
		<input type="hidden" name="list_kensu" value="{{ $query['list_kensu'] ?? '' }}">
		<input type="hidden" name="master_cd" value="{{ $query['master_cd'] ?? '' }}">
		<input type="hidden" name="type" value="{{ $query['type'] ?? '' }}">
		<x-ui.button size="sm" type="submit" value="CSV出力" icon="download">CSV出力</x-ui.button>
	</form>
@if ($maxrows != 0)
	<label for="kensu_act" class="text-[13px] text-muted">表示件数</label>
	<select name="kensu_act" id="kensu_act" class="selectBox ui-select w-auto" onchange="kensuSet(this)">@include('admin.promocion.push._kensu')</select>
@endif
</x-slot:actions>
@if ($maxrows == 0)
	<x-ui.empty icon="inbox" title="該当のデータはありません。" />
@else
<x-ui.table>
<x-slot:head>
	<tr>
		<th scope="col">顧客名</th>
		<th scope="col">電話番号</th>
		<th scope="col">登録店舗</th>
		<th scope="col" class="is-num">年齢</th>
		<th scope="col">性別</th>
		<th scope="col">職業</th>
		<th scope="col">会員登録日</th>
	</tr>
</x-slot:head>
	@foreach ($rows as $row)
		<tr>
			<td class="font-semibold whitespace-nowrap">{{ $row->name }}</td>
			<td class="whitespace-nowrap">{{ $row->tel }}</td>
			<td>{{ $row->shop_name }}</td>
			<td class="is-num">{{ $row->age }}</td>
			<td>{{ $row->kojin_sex }}</td>
			<td>{{ $row->job }}</td>
			<td class="whitespace-nowrap">{{ $row->touroku_ymd }}</td>
		</tr>
	@endforeach
</x-ui.table>
<x-slot:footer>
	@include('admin.promocion.push._pager', ['url' => $detailUrl, 'params' => $query])
</x-slot:footer>
@endif
</x-ui.card>
@endsection
