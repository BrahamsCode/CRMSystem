{{--
    Legacy: system/category1/karute_menu/karute_delete_list.php (売上追加・修正・削除 / ■売上データ削除).
    Variables:
      $shopCd        ?int                     tienda (master: ?shop=; si no, la de la sesión)
      $shopName      ?string                  tb_shop.kaishamei de $shopCd
      $isMaster      bool                     rank master: selector de tiendas
      $shops         Collection<Shop>         opciones de make_shop_options() (solo master)
      $staffOptions  Collection<Staff>        スタッフ de la tienda (disp_flg 1, orden rank, cd)
      $filters       array{date1:string, date2:string, staff:string}  condiciones de búsqueda
      $paginator     ?LengthAwarePaginator    filas 合計 con staff_name, id y name del cliente (null sin tienda)
--}}
@use('App\Services\Customers\LegacyPlain')
@extends('layouts.legacy')

@section('title', '売上追加・修正・削除')

@section('menu', 'clientes')

@section('css')
<link href="{{ asset('legacy/system/category1/karute_menu/css/karute_frm.css') }}" rel="stylesheet" type="text/css" media="all" />
<link href="{{ asset('legacy/system/css/jquery.alerts.css') }}" rel="stylesheet" type="text/css" media="all" />
<link href="{{ asset('legacy/system/css/colorbox.css') }}" rel="stylesheet" type="text/css" media="all" />
<link rel="stylesheet" type="text/css" href="{{ asset('legacy/system/plugin/ui-datepicker/ui.datepicker.css') }}" />
@endsection

@section('js')
<script type="text/javascript" src="{{ asset('legacy/system/plugin/ui-datepicker/ui.datepicker-ja.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/plugin/ui-datepicker/gcalendar-holidays.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/js/jquery.alerts.js') }}"></script>

<script type="text/javascript">
<!--

$(document).ready(function() {

	$(".ac4").accordion('option', 'active', 0);

	$("#date1").datepicker({
		onSelect: function( selectedDate ) {
			var date = $.datepicker.parseDate("yy/mm/dd", selectedDate);
			$( "#date2" ).datepicker( "option", "minDate", date );
			date = new Date(date.getTime() + 60 * 24 * 60 * 60000);
			$( "#date2" ).datepicker( "option", "maxDate", date );
		}
	});

	$("#date2").datepicker({
		onSelect: function( selectedDate ) {
			var date = $.datepicker.parseDate("yy/mm/dd", selectedDate);
			$( "#date1" ).datepicker( "option", "maxDate", date );
			date = new Date(date.getTime() - 60 * 24 * 60 * 60000);
			$( "#date1" ).datepicker( "option", "minDate", date );
		}
	});

	// 店舗選択 ------------------------------------------------------------------------------

	$("#shop").change(function(){

		document.shop_select.submit();

	});

});

// =======================================================================================
// 削除ボタン (el legacy iba por GET a karute_delete_register.php; aquí POST con el mismo contenido).
// El cd va como cadena: un número de 19 cifras pierde precisión en JS y no borraba nada (bug heredado)
// =======================================================================================

function deleteHandler( customerCD, innerGroup ) {

	jConfirm("削除してもよろしいですか？\n削除しない場合は['キャンセル']ボタンを押して下さい","削除確認",function(ret){

		if (ret) {
			document.form_delete.cd.value = customerCD;
			document.form_delete.group.value = innerGroup;
			document.form_delete.submit();
		} else {
			return false;
		}

	});

} // END --- function deleteHandler( customerCD, innerGroup )

-->
</script>
@endsection

@section('content')
<x-ui.card title="売上データ削除">
@if ($isMaster)
<form action="{{ route('admin.ventas.sales.index') }}" method="get" name="shop_select" class="mb-4 flex flex-wrap items-center gap-3">
<select name="shop" id="shop">
@include('admin.ventas.partials.shop_options', ['selected' => $shopCd])
</select>
<span class="text-sm text-muted">※登録・閲覧したい店舗を選択してください。</span>
</form>
@endif

@if ($shopCd)
<x-ui.section :title="$shopCd === -1 ? '全店舗用' : $shopName" :level="3">
<form method="post" name="form1" id="form1" action="{{ route('admin.ventas.sales.index') }}">
@csrf
<input type="hidden" name="shop" value="{{ $shopCd }}" />

<fieldset class="min-w-0">
<legend class="mb-3 font-heading text-base font-semibold text-ink">検索条件</legend>
<x-ui.toolbar>
<x-ui.field label="登録日時" for="date1" help="例)2012/01/01～2012/02/29">
<div class="flex items-center gap-2"><input type="text" name="date1" id="date1" class="inputM" value="{{ $filters['date1'] }}" /><span>～</span><input type="text" name="date2" id="date2" class="inputM" value="{{ $filters['date2'] }}" /></div>
</x-ui.field>
<x-ui.field label="スタッフ名" for="staff">
<select name="staff" id="staff">
<option value="">▼スタッフ選択</option>
@foreach ($staffOptions as $staff)
<option value="{{ $staff->cd }}"@if ((string) $staff->cd === $filters['staff']) selected="selected"@endif>{{ LegacyPlain::text($staff->name) }}</option>
@endforeach
</select>
</x-ui.field>
<x-slot:actions>
<x-ui.button variant="primary" type="submit" name="search" id="search" value="この条件で検索する" icon="search">この条件で検索する</x-ui.button>
</x-slot:actions>
</x-ui.toolbar>
</fieldset>
</form>
<div id="result"> </div>
</x-ui.section>
@endif
</x-ui.card>

@if ($shopCd)
<x-ui.card title="検索結果" flush>
@if ($paginator && $paginator->count() > 0)
<x-ui.table>
<x-slot:head><tr>
<th scope="col">登録日時</th>
<th scope="col">顧客ID</th>
<th scope="col">顧客名</th>
<x-ui.th numeric>金額</x-ui.th>
<th scope="col">スタッフ名</th>
<th scope="col"><span class="sr-only">削除</span></th>
</tr></x-slot:head>
@foreach ($paginator as $i => $row)
@php $deleteJs = 'deleteHandler(' . \Illuminate\Support\Js::from((string) (int) $row->tb_customer_cd) . ',' . \Illuminate\Support\Js::from((string) (int) $row->category_inner_group) . ')'; @endphp
<tr>
<td class="tnum whitespace-nowrap">{{ \Illuminate\Support\Carbon::createFromTimestamp((int) $row->touroku_date, 'Asia/Tokyo')->format('Y/m/d h:i') }}</td>
<td class="tnum">{{ $row->id }}</td>
<td>{{ $row->name }}</td>
<td class="is-num tnum whitespace-nowrap">{{ number_format((float) $row->float_data) }}円</td>
<td>{{ LegacyPlain::text($row->staff_name) }}</td>
<td class="text-right">
<x-ui.button size="sm" variant="danger" icon="trash" value="削除" :onclick="$deleteJs">削除</x-ui.button></td>
</tr>
@endforeach
</x-ui.table>

<div class="px-5 pb-4">
@include('admin.ventas.partials.page_control', [
    'pageUrl' => fn (int $p) => route('admin.ventas.sales.index', [
        'page' => $p, 'shop' => $shopCd, 'date1' => $filters['date1'], 'date2' => $filters['date2'],
        'staff' => $filters['staff'], 'kensu' => $paginator->perPage(),
    ]),
])
</div>

<form method="post" name="form_delete" id="form_delete" class="displayNone" action="{{ route('admin.ventas.sales.destroy') }}">
@csrf
<input type="hidden" name="act" value="del" />
<input type="hidden" name="shop" value="{{ $shopCd }}" />
<input type="hidden" name="staff" value="{{ $filters['staff'] }}" />
<input type="hidden" name="date1" value="{{ $filters['date1'] }}" />
<input type="hidden" name="date2" value="{{ $filters['date2'] }}" />
<input type="hidden" name="cd" value="" />
<input type="hidden" name="group" value="" />
</form>

@else
<x-ui.empty icon="receipt" title="履歴がありません。" />
@endif
</x-ui.card>
@endif
@endsection
