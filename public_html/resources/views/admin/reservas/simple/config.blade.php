{{-- Legacy: system/category3/reservation/config.php + inc/check_select.php (予約項目設定: tb_koumoku con tb_name = 'tb_reserve').
     Variables:
       $items     Collection filas de tb_koumoku (cd, tb_koumoku_name, koumoku_disp, koumoku_check) ORDER BY cd
       $siteName  nombre del sitio
     La fila 担当者指名 del 飲食店版 que ocultaba check_select.php dependía de $tb_package_master_array, que config.php
     nunca cargaba: se muestran todas.
     UI moderna (S4 en préstamo de S2): x-ui.card/table, una fila por 項目 con las 2 columnas de la leyenda; mismos names e ids. --}}
@extends('layouts.legacy')

@section('menu', 'promocion')
@section('title', '予約項目設定 - ' . $siteName)

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac5").accordion({ collapsible: true , active: false});
	$(".ac5").accordion('option', 'active', 0);
	window.scroll(0,0);

});
</script>
@endsection

@section('content')
<form method="post" name="form1" id="form1" class="form" action="{{ route('admin.reservas.simple.config.update') }}">
@csrf
<x-ui.card title="予約項目設定" description="顧客情報" class="max-w-3xl" flush>
<x-ui.table>
<x-slot:head><tr>
	<th scope="col"><span class="sr-only">項目</span></th>
	<th scope="col" class="text-center"><span class="ui-badge ui-badge--info whitespace-nowrap">登録時表示項目</span></th>
	<th scope="col" class="text-center"><span class="ui-badge ui-badge--danger whitespace-nowrap">必須項目</span></th>
</tr></x-slot:head>
@foreach ($items as $item)
@php $itemNo = $loop->iteration; @endphp
	<tr>
	<th scope="row" class="font-normal">{{ $item->tb_koumoku_name }}</th>
		<td class="text-center"><label class="cellLable ui-check m-0"><input type="checkbox" name="item_cd1_{{ $itemNo }}" id="item_cd1_{{ $itemNo }}" value="1" @checked((float) $item->koumoku_disp == 1) /><span class="sr-only">{{ $item->tb_koumoku_name }} 登録時表示項目</span></label></td>
		<td class="text-center"><label class="cellLable ui-check m-0"><input type="checkbox" name="item_cd2_{{ $itemNo }}" id="item_cd2_{{ $itemNo }}" value="1" @checked((float) $item->koumoku_check == 1) /><span class="sr-only">{{ $item->tb_koumoku_name }} 必須項目</span></label>
		<input type="hidden" name="item_cd{{ $itemNo }}" id="item_cd{{ $itemNo }}" value="{{ $item->cd }}" />
		</td>
	</tr>
@endforeach
</x-ui.table>
<x-slot:footer>
<input type="hidden" name="item_max_no" value="{{ $items->count() }}">
<input type="hidden" name="act" value="up">
<x-ui.button variant="primary" type="submit" name="enter" id="enter" value="この内容で変更する">この内容で変更する</x-ui.button>
</x-slot:footer>
</x-ui.card>
</form>
@endsection
