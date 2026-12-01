{{--
	来店履歴一覧 (日別) — legacy: system/category3/visit/day_visit_list.php
	Variables (VisitStatsService::day() + controlador): $shops, $isMaster, $periods, $requestShopCd, $submitted,
	$kikan, $shopCd, $selectedDay, $kensu, $page, $mmm, $ddd, $hhh, $table, $list, $hasVisits
	Añadido: botón CSVファイル出力 (daycsv_download.php existía vacío en el legacy).
	UI moderna (paso 1): sin import.css; tabla de recuento con la primera columna fija y scroll propio (visit/_estilos).
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', '来店履歴一覧 - ' . $siteName)

@section('css')
@include('admin.promocion.visit._estilos')
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac4").accordion('option', 'active', 0);
});
</script>
@endsection

@section('content')
@php
	$self = route('admin.promocion.visit.day');
	// Parámetros que conservan los enlaces (el legacy perdía shop_cd y la fecha al paginar)
	$base = ['shop_cd' => $shopCd, 'kikan' => $kikan, 'date' => $selectedDay ?? null];
	$addstr = '&mmm='.rawurlencode((string) $mmm).'&ddd='.rawurlencode((string) $ddd).'&hhh='.rawurlencode((string) $hhh)
		.'&shop_cd='.rawurlencode((string) $shopCd).'&kikan='.rawurlencode((string) $kikan);
	$pageUrl = fn ($p) => $self.'?'.http_build_query(['page' => $p, 'kensu' => $kensu, 'mmm' => $mmm, 'ddd' => $ddd, 'hhh' => $hhh] + $base);
@endphp

<x-ui.card title="来店履歴抽出">
<form method="post" name="form_search" id="form_search" class="flex flex-wrap items-end gap-3" action="{{ $self }}">
@if ($isMaster)
<x-ui.field label="店舗" for="dv_shop_cd" class="mb-0 min-w-[200px] flex-1">
<select name="shop_cd" id="dv_shop_cd" class="ui-select">
@foreach ($shops as $shop)
<option value="{{ $shop->cd }}"@selected((string) $shop->cd === $requestShopCd)>{{ $shop->kaishamei }}</option>
@endforeach
</select>
</x-ui.field>
@else
<x-ui.field label="店舗" class="mb-0 min-w-[200px] flex-1"><p class="py-2 font-semibold">{{ $shops->first()->kaishamei }}</p></x-ui.field>
<input type="hidden" name="shop_cd" value="{{ $shops->first()->cd }}">
@endif
<x-ui.field label="期間" for="dv_kikan" class="mb-0 min-w-[140px]">
<select name="kikan" id="dv_kikan" class="ui-select">
@foreach ($periods as $i => $label)
<option value="{{ $i }}"@selected($requestShopCd !== '' && $kikan === $i)>{{ $label }}</option>
@endforeach
</select>
</x-ui.field>
<x-ui.button variant="primary" type="submit" name="submit" value="表示" icon="search">表示</x-ui.button>
</form>
</x-ui.card>

@if ($hasVisits)

<x-ui.card title="来客数一覧" flush>
<x-slot:actions>
<form method="post" action="{{ route('admin.promocion.visit.day-csv') }}">
<input type="hidden" name="shop_cd" value="{{ $shopCd }}" />
<input type="hidden" name="kikan" value="{{ $kikan }}" />
<input type="hidden" name="date" value="{{ $selectedDay }}" />
<input type="hidden" name="act" value="csv_download" />
<x-ui.button type="submit" name="enter" id="enter" value="CSVファイル出力" icon="download" size="sm">CSVファイル出力</x-ui.button>
</form>
</x-slot:actions>
<div class="ui-table-wrap">
<table class="vs-matrix">
@if ($kikan !== 2) {{-- 時間別、日別 --}}
<thead>
	<tr>
		<th scope="col"><span class="sr-only">日付</span></th>
@for ($i = 5; $i < 29; $i++)
		<th scope="col">{{ $i < 24 ? $i : $i - 24 }}</th>
@endfor
		<th scope="col" class="vs-total">{{ $kikan === 1 ? '小計' : '合計' }}</th>
	</tr>
</thead>
<tbody>
@foreach ($table['days'] as $row)
	<tr>
		<td>{{ $row['date'] }}</td>
@foreach ($row['counts'] as $i => $count)
@php($hour = ($i + 5) % 24)
		<td>@if ($count > 0)<a href="{{ $self }}?{{ http_build_query($base + ['ddd' => $row['day'], 'hhh' => $hour, 'page' => $page]) }}" class="graLink"><span class="graBar" style="height: {{ $count * 2 }}px;"></span></a>@endif<small class="graKensu">{{ $count }}</small></td>
@endforeach
		<td class="vs-total">{{ $row['total'] }}</td>
	</tr>
@endforeach
</tbody>
@if ($kikan === 1) {{-- 時間別 --}}
<tfoot>
	<tr>
		<td>合計</td>
@foreach ($table['hourTotals'] as $sum)
		<th>{{ $sum }}</th>
@endforeach
		<th class="vs-total">{{ $table['total'] }}</th>
	</tr>
</tfoot>
@endif

@else {{-- 年間 --}}
<thead>
	<tr>
		<th scope="col"><span class="sr-only">月</span></th>
@for ($i = 1; $i <= 31; $i++)
		<th scope="col">{{ $i }}日</th>
@endfor
		<th scope="col" class="vs-total">小計</th>
	</tr>
</thead>
<tbody>
@foreach ($table['months'] as $row)
	<tr>
		<td>{{ $row['month'] }}月</td>
@foreach ($row['counts'] as $i => $count)
		<td>@if ($count > 0)<a href="{{ $self }}?{{ http_build_query($base + ['mmm' => $row['month'], 'ddd' => $i, 'hhh' => 5, 'page' => $page]) }}" class="graLink"><span class="graBar" style="height: {{ $count * 2 }}px;"></span></a>@endif<small class="graKensu">{{ $count }}</small></td>
@endforeach
		<td class="vs-total">{{ $row['total'] }}</td>
	</tr>
@endforeach
</tbody>
<tfoot>
	<tr>
		<td>合計</td>
@foreach ($table['dayTotals'] as $sum)
		<th>{{ $sum }}</th>
@endforeach
		<th class="vs-total">{{ $table['total'] }}</th>
	</tr>
</tfoot>
@endif
</table>
</div>
</x-ui.card>

<x-ui.card title="来客一覧" flush>
<x-ui.table>
<x-slot:head><tr><th scope="col">顧客ID</th><th scope="col">氏名</th><th scope="col" class="is-num">来店回数</th></tr></x-slot:head>
@foreach ($list['rows'] as $row)
<tr>
	<td><a href="/system/category1/customer/customer_detail.php?kaiin_cd={{ (int) $row->user_cd }}&amp;from_visit=visit1&amp;page={{ $page }}{{ $addstr }}">{{ $row->user_id }}</a></td>
	<td class="font-semibold whitespace-nowrap">{{ $row->name }}</td>
	<td class="is-num">{{ $row->count }}</td>
</tr>
@endforeach
</x-ui.table>
@if ($list !== null && $list['maxPage'] > 1)
<x-slot:footer><x-ui.pager :page="$page" :last="$list['maxPage']" :url="$pageUrl" class="m-0" /></x-slot:footer>
@endif
</x-ui.card>

<form method="post" name="form1" id="form1" class="form" action="">

</form>

@elseif ($submitted)
<x-ui.card><x-ui.empty icon="inbox" title="現在データはありません。" /></x-ui.card>
@endif
@endsection
