{{--
	クーポン利用数確認 — legacy: system/category3/mycoupon/mycoupon_stats.php
	UI moderna (paso 1): x-ui.card/field/radio/table/pager; mismos nombres de campo y datepicker.
	Variables: $rows (paginador), $mode (título del periodo), $shops, $shopCd, $isMaster, $filters, $kubunLabels
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', 'クーポン ' . $mode . ' - ' . $siteName)

@php
	$k = $filters['kikan_option'];
	$query = array_merge($filters, ['page' => $rows->currentPage()]);
@endphp

@section('css')
<link rel="stylesheet" type="text/css" href="{{ asset('legacy/system/plugin/ui-datepicker/ui.datepicker.css') }}" />
@include('admin.promocion.mycoupon._estilos')
@endsection

@section('js')
<script type="text/javascript" src="{{ asset('legacy/system/plugin/ui-datepicker/ui.datepicker-ja.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/plugin/ui-datepicker/gcalendar-holidays.js') }}"></script>
<script type="text/javascript">
$(document).ready(function() {
	$(".ac7").accordion('option', 'active', 0);
	$("#search_start, #search_end").datepicker();
});
</script>
@endsection

@section('content')
<x-ui.card title="クーポン 抽出">
<form method="post" name="form1" id="form1" class="form" action="{{ route('admin.promocion.coupons.stats') }}" autocomplete="off">
@csrf
<div class="grid gap-4">
@if ($isMaster)
<x-ui.field label="使用店舗" for="cs_shop_cd" :class="'mb-0 max-w-md' . ($shops->count() < 2 ? ' displayNone' : '')">
<select name="shop_cd" id="cs_shop_cd" class="ui-select">
<option value="-1">全店舗</option>
@foreach ($shops as $s)
<option value="{{ $s->cd }}" @selected($shopCd === (string) $s->cd)>{{ $s->kaishamei }}</option>
@endforeach
</select>
</x-ui.field>
@else
<x-ui.field label="使用店舗" class="mb-0"><p class="py-2 font-semibold">{{ $shops->first()?->kaishamei }}</p></x-ui.field>
<input type="hidden" name="shop_cd" value="{{ $shops->first()?->cd }}">
@endif
<x-ui.field label="期間" class="mb-0">
<div class="flex flex-col gap-2">
	<x-ui.radio name="kikan_option" value="1" :checked="$k === '' || $k === '1'">本日分</x-ui.radio>
	<x-ui.radio name="kikan_option" value="2" :checked="$k === '2'">昨日分</x-ui.radio>
	<x-ui.radio name="kikan_option" value="3" :checked="$k === '3'">過去一週間分</x-ui.radio>
	<x-ui.radio name="kikan_option" value="4" :checked="$k === '4'">過去一ヶ月分</x-ui.radio>
	<x-ui.radio name="kikan_option" value="5" :checked="$k === '5'">今月分</x-ui.radio>
	<div class="cp-dates">
		<x-ui.radio name="kikan_option" value="6" :checked="$k === '6'">期間指定</x-ui.radio>
		<input type="text" name="search_start" id="search_start" class="ui-input w-[9em]" value="{{ $filters['search_start'] }}" maxlength="10" style="ime-mode:disabled;" aria-label="開始日" /><span>～</span>
		<input type="text" name="search_end" id="search_end" class="ui-input w-[9em]" value="{{ $filters['search_end'] }}" maxlength="10" style="ime-mode:disabled;" aria-label="終了日" />
	</div>
</div>
</x-ui.field>
<div><x-ui.button variant="primary" type="submit" name="submit" value="表示" icon="search">表示</x-ui.button></div>
</div>
</form>
</x-ui.card>

@if ($rows->total() > 0)
<x-ui.card :title="$mode" :description="$rows->total() . '件の該当結果がありました。'" flush>
<x-ui.table>
<x-slot:head>
  <tr>
    <th scope="col">ID</th>
    <th scope="col">使用区分</th>
    <th scope="col">タイトル</th>
    <th scope="col" class="is-num">使用数</th>
    <th scope="col">利用者照会</th>
    <th scope="col">利用統計</th>
  </tr>
</x-slot:head>
@foreach ($rows as $i => $row)
  <tr>
    <td class="text-muted">{{ $row->cd }}</td>
    <td>{{ $kubunLabels[(int) $row->coupon_kubun] ?? '' }}</td>
    <td>{{ $row->title }}</td>
    <td class="is-num">{{ $row->cnt }}</td>
    <td><x-ui.button size="sm" :href="route('admin.promocion.coupons.stats.show', array_merge($query, ['cd' => $row->cd]))">照会</x-ui.button></td>
    <td><x-ui.button size="sm" :href="route('admin.promocion.coupons.show', array_merge($query, ['cd' => $row->cd]))">詳細</x-ui.button></td>
  </tr>
@endforeach
</x-ui.table>
@if ($rows->lastPage() > 1)
<x-slot:footer><x-ui.pager :page="$rows->currentPage()" :last="$rows->lastPage()" :url="fn ($l) => route('admin.promocion.coupons.stats', array_merge($filters, ['page' => $l]))" class="m-0" /></x-slot:footer>
@endif
</x-ui.card>
@else
<x-ui.card :title="$mode"><x-ui.empty icon="receipt" title="該当データがありません。" /></x-ui.card>
@endif
@endsection
