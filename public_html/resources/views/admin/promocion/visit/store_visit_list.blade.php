{{--
	個別来店履歴 — legacy: system/category3/visit/store_visit_list.php
	Variables: $kikan, $periods, $data (VisitStatsService::shopTable() o null), $visitors, $selectedDay, $submitted
	El formulario CSVファイル出力 estaba comentado en el legacy (storecsv_download.php solo escribía 今日): se activa.
	UI moderna (paso 1): las dos tablas del legacy (nombres a la izquierda, recuento a la derecha) pasan a una sola,
	con la columna del店舗 fija y scroll propio (visit/_estilos).
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', '個別来店履歴 - ' . $siteName)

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
<x-ui.card title="個別来店履歴抽出">
<form method="post" name="form_search" id="form_search" class="flex flex-wrap items-end gap-3" action="{{ route('admin.promocion.visit.store-list') }}">
<x-ui.field label="期間" for="sv_kikan" class="mb-0 min-w-[160px]">
<select name="kikan" id="sv_kikan" class="ui-select">
@foreach ($periods as $i => $label)
<option value="{{ $i }}"@selected($submitted && $kikan === $i)>{{ $label }}</option>
@endforeach
</select>
</x-ui.field>
<x-ui.button variant="primary" type="submit" name="submit" value="表示" icon="search">表示</x-ui.button>
</form>
</x-ui.card>

@if ($data !== null && $visitors->isNotEmpty())

<x-ui.card title="来客数一覧" flush>
<x-slot:actions>
<form method="post" action="{{ route('admin.promocion.visit.store-csv') }}">
<input type="hidden" name="kikan" value="{{ $kikan }}" />
<input type="hidden" name="date" value="{{ $selectedDay }}" />
<input type="hidden" name="act" value="csv_download" />
<x-ui.button type="submit" name="enter" id="enter" value="CSVファイル出力" icon="download" size="sm">CSVファイル出力</x-ui.button>
</form>
</x-slot:actions>
<div class="ui-table-wrap">
<table class="vs-matrix">
<thead>
	<tr>
		<th scope="col"><span class="sr-only">店舗</span></th>
@foreach ($data['columns'] as $column)
		<th scope="col">{{ $column[0] }}</th>
@endforeach
		<th scope="col" class="vs-total">小計</th>
	</tr>
</thead>
<tbody>
@foreach ($data['rows'] as $row)
	<tr>
		<th scope="row"><span class="vs-name" title="{{ $row['name'] }}">{{ $row['name'] }}</span></th>
@foreach ($row['counts'] as $i => $count)
@if ($kikan === 0)
		<td>{{ $count }}</td>
@else
		<td>@if ($count > 0)<a href="{{ route('admin.promocion.visit.day', ['shop_cd' => $row['cd'], 'kikan' => $kikan - 1, 'date' => $data['columns'][$i][1]]) }}">{{ $count }}</a>@else{{ $count }}@endif</td>
@endif
@endforeach
		<td class="vs-total">{{ $row['total'] }}</td>
	</tr>
@endforeach
</tbody>
<tfoot>
	<tr>
		<th scope="row">合計</th>
@foreach ($data['totals'] as $sum)
		<th>{{ $sum }}</th>
@endforeach
		<th class="vs-total">{{ $data['total'] }}</th>
	</tr>
</tfoot>
</table>
</div>
</x-ui.card>

<x-ui.card title="来客一覧" flush>
<x-ui.table>
<x-slot:head><tr><th scope="col"><span class="sr-only">選択</span></th><th scope="col">No.</th><th scope="col">顧客ID</th><th scope="col">氏名</th><th scope="col" class="is-num">来店回数</th></tr></x-slot:head>
@foreach ($visitors as $n => $row)
<tr>
	<td><input type="checkbox" class="ui-check" name="chk_kaiin[{{ (int) $row->user_cd }}]" aria-label="{{ $row->name }}"/></td>
	<td class="text-muted">{{ $n + 1 }}</td>
	<td><a href="/system/category1/customer/customer_detail.php?kaiin_cd={{ (int) $row->user_cd }}&amp;shop_cd=&amp;kikan={{ $kikan }}&amp;from_visit=visit2">{{ $row->user_id }}</a></td>
	<td class="font-semibold whitespace-nowrap">{{ $row->name }}</td>
	<td class="is-num">{{ $row->count }}</td>
</tr>
@endforeach
</x-ui.table>
</x-ui.card>

@elseif ($submitted)
<x-ui.card><x-ui.empty icon="inbox" title="現在データはありません。" /></x-ui.card>
@endif
@endsection
