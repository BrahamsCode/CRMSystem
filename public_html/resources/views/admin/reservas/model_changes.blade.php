{{-- Legacy: system/category3/reservation/model_reservation.php (予約機種一覧: tb_change_model con socio, tienda y puntos).
     Variables:
       $rows      array filas de la página: customer_cd (login_id), customer_name, customer_tel, shop_name, touroku ('Y年m月d日'),
                  resevation_type, resevation ('Y年m月d日'), next_model, service_point (int)
       $total     filas en total
       $kensu, $page, $maxPage  paginación (category1/inc/page_control.php: 20 por defecto)
       $siteName  nombre del sitio
     El texto sin datos usa $tool_name['mail_tool_name'] (kihon.php → getMailmagazineName): お知らせ con la app activa, si no メール (PromocionMenu::tool de S3).
     UI moderna (S4 en préstamo de S2): x-ui.card/table/empty y nav.ui-pager; mismos CSV (csv_print), #kensu_act y kensuSet. --}}
@use('App\Services\Customers\LegacyPlain')
@extends('layouts.legacy')

@section('menu', 'promocion')
@section('title', '予約機種一覧一覧 - ' . $siteName)

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac111").accordion({ collapsible: true , active: false});
	$(".ac111").accordion('option', 'active', 0);
	window.scroll(0,0);

	$("#checkAll").click(function(e) {
		var c = $(this).attr('checked');
		$(".delCheckbox").attr('checked', c);
	});
});

{{-- kensuSet no estaba definida en el legacy (el selector no hacía nada): se navega con ?kensu= --}}
function kensuSet(parts){
	location.href = "{{ route('admin.reservas.model-changes') }}?kensu=" + parts.value;
}
</script>
@endsection

@php
    $pageUrl = fn (int $p) => route('admin.reservas.model-changes', ['page' => $p, 'kensu' => $kensu]);
    $from = ($page - 1) * $kensu;
@endphp

@section('content')
@if ($total == 0)
<x-ui.card title="予約機種一覧"><x-ui.empty :title="'現在過去' . \App\Services\Promotions\PromocionMenu::tool() . '配信はありません'" /></x-ui.card>
@else
<x-ui.card title="予約機種一覧" :description="($from + 1) . '件～' . min($from + $kensu, $total) . '件目/' . $total . '件中'" flush>
<x-slot:actions>
	<label for="kensu_act" class="text-sm text-muted">表示件数</label>
	<select name="kensu_act" id="kensu_act" class="ui-select w-auto" onchange="kensuSet(this)">
@for ($i = 1; $i <= 5; $i++)
<option value="{{ $i * 10 }}" @selected($kensu == $i * 10)>{{ $i * 10 }}</option>
@endfor
	</select>
	<form action="{{ route('admin.reservas.model-changes') }}" method="POST">
		@csrf
		<input type="hidden" name="csv_print" value="1">
		<x-ui.button type="submit" icon="download" value="CSV出力">CSV出力</x-ui.button>
	</form>
</x-slot:actions>
<x-ui.table>
	<x-slot:head><tr>
		<th scope="col">ID</th>
		<th scope="col">名前</th>
		<th scope="col">電話番号</th>
		<th scope="col">登録番号</th>
		<th scope="col">予約申込日</th>
		<th scope="col">ご希望予約時期</th>
		<th scope="col">該当する予約時期</th>
		<th scope="col">希望機種</th>
		<th scope="col" class="is-num">保有ポイント数</th>
	</tr></x-slot:head>
	@foreach ($rows as $row)
		<tr>
			<td class="tnum whitespace-nowrap">{{ $row['customer_cd'] }}</td>
			<td class="whitespace-nowrap">{{ $row['customer_name'] }}</td>
			<td class="tnum whitespace-nowrap">{{ $row['customer_tel'] }}</td>
			<td>{{ LegacyPlain::text($row['shop_name']) }}</td>
			<td class="tnum whitespace-nowrap">{{ $row['touroku'] }}</td>
			<td>{{ $row['resevation_type'] }}</td>
			<td class="tnum whitespace-nowrap">{{ $row['resevation'] }}</td>
			<td>{{ $row['next_model'] }}</td>
			<td class="is-num tnum whitespace-nowrap">{{ number_format($row['service_point']) }} pt</td>
		</tr>
	@endforeach
</x-ui.table>
</x-ui.card>

@if (($page != 1 && $kensu < $total) || $maxPage > 1)
<nav class="ui-pager" aria-label="ページ">
@if ($page != 1 && $kensu < $total)<a href="{{ $pageUrl($page - 1) }}" rel="prev"><x-ui.icon name="chevron-left" :size="16" />戻る</a>@endif
@if ($maxPage > 1)
@for ($l = max(1, $page - 2); $l <= min($maxPage, $page + 2); $l++)
@if ($l == $page)<span aria-current="page">{{ $l }}</span>@else<a href="{{ $pageUrl($l) }}">{{ $l }}</a>@endif
@endfor
@endif
@if ($page < $maxPage)<a href="{{ $pageUrl($page + 1) }}" rel="next">次へ<x-ui.icon name="chevron-right" :size="16" /></a>@endif
</nav>
@endif
@endif
@endsection
