{{--
	利用者照会 — legacy: system/category3/mycoupon/mycoupon_stats_detail.php
	UI moderna (paso 1): x-ui.card/table; botón 詳細 con la misma ventana window.open.
	Variables: $rows (paginador: cd, id, name, last_used, cnt), $times [cd => usos], $mode
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', 'クーポン ' . $mode . ' - ' . $siteName)

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac7").accordion('option', 'active', 0);
});
</script>
@endsection

@section('content')
@if ($rows->total() > 0)
<x-ui.card :title="$mode" flush>
<x-ui.table>
<x-slot:head>
	<tr>
		<th scope="col">会員番号</th>
		<th scope="col">名前</th>
		<th scope="col" class="is-num">使用数</th>
		<th scope="col">使用時間</th>
		<th scope="col">会員詳細</th>
	</tr>
</x-slot:head>
@foreach ($rows as $i => $row)
@php
	$detail = Route::has('admin.clientes.show')
		? route('admin.clientes.show', ['customer' => $row->cd, 'wintype' => 'no_headers'])
		: '/system/category1/inc/customer_detail.php?kaiin_cd=' . $row->cd . '&wintype=no_headers';
@endphp
	<tr>
		<td class="text-muted">{{ $row->id }}</td>
		<td>{{ $row->name }}</td>
		<td class="is-num">{{ $row->cnt }}</td>
		<td class="whitespace-nowrap">@if ((int) $row->cnt === 1){{ date('Y/m/d H:i', (int) $row->last_used) }}@else @foreach ($times[$row->cd] ?? [] as $t){{ date('Y/m/d H:i', (int) $t) }}<br/>@endforeach @endif</td>
		<td>
			<x-ui.button size="sm" onclick="javascript:window.open('{{ $detail }}', 'mywindow1', 'width=970, height=550, menubar=no, toolbar=no, scrollbars=yes');" value="詳細">詳細</x-ui.button>
		</td>
	</tr>
@endforeach
</x-ui.table>
</x-ui.card>
@else
<x-ui.card :title="$mode"><x-ui.empty icon="users" title="該当データがありません。" /></x-ui.card>
@endif
@endsection
