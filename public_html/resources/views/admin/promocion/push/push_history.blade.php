{{--
	プッシュ集計 — legacy: system/category3/push/push_history.php
	Variables: $rows (PushReport::history() con body y audience), $kensu, $page, $maxrows, $activeAc
	UI moderna (paso 1): x-ui.card/table y _pager; se conservan form_search y #kensu_act (kensuSet).
--}}
@php
	$pageTitle = 'プッシュ集計';
	$from = ($page - 1) * $kensu;
	$listUrl = route('admin.promocion.push.history');
@endphp
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', $pageTitle . '一覧 - ' . $siteName)

@section('css')
<style>
.message_cell div {
    display: block;
    height: 50px;
    overflow: auto;
    border: none;
}
.message_cell p {
    max-width: 140px;
}
</style>
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$("{{ $activeAc }}").accordion('option', 'active', 0);
	window.scroll(0,0);
});

//表示件数の制御 (el legacy llamaba a kensuSet sin definirla)
function kensuSet(parts){
	document.form_search.kensu.value = parts.value;
	document.form_search.submit();
}
</script>
@endsection

@section('content')
<form method="get" name="form_search" id="form_search" class="displayNone" action="{{ $listUrl }}">
<input type="hidden" name="kensu" value="{{ $kensu }}" />
<input type="hidden" name="page" value="{{ $page }}" />
</form>

@if ($maxrows == 0)
<x-ui.card :title="$pageTitle"><x-ui.empty icon="inbox" title="該当のデータはありません。" /></x-ui.card>
@else
<x-ui.card :title="$pageTitle" :description="($from + 1) . '件～' . min($from + $kensu, $maxrows) . '件目/' . $maxrows . '件中'" flush>
<x-slot:actions>
	<label for="kensu_act" class="text-[13px] text-muted">表示件数</label>
	<select name="kensu_act" id="kensu_act" class="selectBox ui-select w-auto" onchange="kensuSet(this)">@include('admin.promocion.push._kensu')</select>
</x-slot:actions>
<x-ui.table>
<x-slot:head>
	<tr>
		<th scope="col">配信日</th>
		<th scope="col">曜日</th>
		<th scope="col">時間帯</th>
		<th scope="col">配信対象</th>
		<th scope="col">タイトル</th>
		<th scope="col">内容</th>
		<th scope="col" class="is-num">会員件数<br><small class="font-normal">条件でヒットする件数</small></th>
		<th scope="col" class="is-num">配信数</th>
		<th scope="col" class="is-num">閲覧数</th>
		<th scope="col" class="is-num">未読人数</th>
		<th scope="col" class="is-num">閲覧率</th>
	</tr>
</x-slot:head>
	@foreach ($rows as $row)
	@php($detail = fn (string $type) => route('admin.promocion.push.history.show') . '?' . http_build_query(['list_page' => $page, 'list_kensu' => $kensu, 'master_cd' => $row->cd, 'type' => $type]))
		<tr>
			<td class="whitespace-nowrap">{{ $row->push_date }}</td>
			<td>{{ $row->push_date_week }}</td>
			<td class="whitespace-nowrap">{{ $row->push_date_time }}</td>
			<td class="message_cell"><p>{{ $row->search_display }}</p></td>
			<td class="message_cell font-semibold"><p>{{ $row->title }}</p></td>
			<td class="message_cell"><div>{!! $row->body !!}</div></td>
			<td class="is-num">{{ $row->audience }}</td>
			<td class="is-num"><a href="{{ $detail('haishin') }}">{{ $row->haishin }}</a></td>
			<td class="is-num"><a href="{{ $detail('eturan') }}">{{ $row->opened }}</a></td>
			<td class="is-num">{{ $row->haishin - $row->opened }}</td>
			<td class="is-num">{{ $row->rate }}</td>
		</tr>
	@endforeach
</x-ui.table>
<x-slot:footer>
	@include('admin.promocion.push._pager', ['url' => $listUrl, 'params' => []])
</x-slot:footer>
</x-ui.card>
@endif
@endsection
