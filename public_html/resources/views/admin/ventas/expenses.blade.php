{{--
    Legacy: system/category1/karute_menu/keihi.php (経費管理).
    Variables:
      $expense          ?object               fila de tb_customer_sub (form -10) que se edita (?cd=) o null en el alta
      $date             string                使用日 'Y/m/d' (la del gasto o la de hoy)
      $isMaster         bool                  rank master: selector de tiendas
      $shops            Collection<Shop>      opciones de make_shop_options() (solo master)
      $sessionShopCd    ?int                  tienda de la sesión (no master)
      $sessionShopName  ?string               su kaishamei
      $paginator        LengthAwarePaginator  経費一覧 (filas de tb_customer_sub)
    UI moderna (S4 en préstamo de S2): x-ui.card/field/table; mismos names e ids (#shop #date1 #mokuteki #price, form1,
    form_delete, submitChk/submitChk2 con jAlert/jConfirm y el datepicker). Ya no carga stafftotal.css (solo .staffShuukei).
--}}
@use('App\Services\Customers\LegacyPlain')
@extends('layouts.legacy')

@section('title', '経費管理 - ' . $siteName)

@section('menu', 'clientes')

@section('css')
<link href="{{ asset('legacy/system/css/jquery.alerts.css') }}" rel="stylesheet" type="text/css" media="all" />
<link href="{{ asset('legacy/system/plugin/ui-datepicker/ui.datepicker.css') }}" rel="stylesheet" type="text/css" />
@endsection

@section('js')
<script type="text/javascript" src="{{ asset('legacy/system/plugin/ui-datepicker/ui.datepicker-ja.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/js/jquery.alerts.js') }}"></script>

<script type="text/javascript">
<!--

$(document).ready(function() {

	$(".ac4").accordion('option', 'active', 0);

	$("#date1").datepicker({
		dateFormat:"yy/mm/dd"
	});

});

function submitChk() {

	var errorMess = "";
	var errorFlg = 0;

	if ($('#shop').val() == '') {

		errorMess += '・店舗を選択してください。\n';
		errorFlg = 1;

	}

	var price = parseInt($('#price').val());
	if (isNaN(price)) price = 0;
	if (price <= 0) {

		errorMess += '・使用金額を入力してください。';
		errorFlg = 1;

	}

	if(errorFlg == 1){
		jAlert(errorMess,'入力エラー');
		return false;
	}else{
		jConfirm (
			"この内容で登録してもよろしいですか？\n書き直す場合は['キャンセル']ボタンを押して下さい。",
			"登録確認",
			 function(ret){

				if (ret == false) {
					return false;
				} else {
					document.form1.submit();
				}

		});
	}

	return false;

} // function submitChk () --- END

function submitChk2(val) {
		jConfirm (
			"削除してもよろしいですか？\n\n削除しない場合は['キャンセル']ボタンを押して下さい",
			"削除確認",
			 function(ret){

				if (ret == false) {
					return false;
				} else {
					var form = document.form_delete;
					form.action = "{{ route('admin.ventas.expenses.destroy', '__CD__') }}".replace('__CD__', val);
					form.cd.value = val;
					form.submit();
				}

		});
} // function submitChk2 () --- END

@include('admin.ventas.partials.numbersonly')

-->
</script>
@endsection

@section('content')
<form method="post" name="form1" id="form1" class="form" action="{{ $expense ? route('admin.ventas.expenses.update', $expense->cd) : route('admin.ventas.expenses.store') }}" onsubmit="return submitChk()">
@csrf
<x-ui.card title="経費管理" description="使用した経費の情報を入力してください" class="max-w-3xl">

@if ($errors->any())
<x-ui.alert variant="danger" class="mb-4">{!! nl2br(e(implode("\n", $errors->all()))) !!}</x-ui.alert>
@endif

<x-ui.field label="集計を行うスタッフ" for="shop">
@if (! $isMaster)
	<p class="py-2">{{ LegacyPlain::text($sessionShopName) }}</p><input type="hidden" name="shop" id="shop" value="{{ $sessionShopCd }}" />
@else
	<select name="shop" id="shop" class="ui-select">
	@include('admin.ventas.partials.shop_options', ['selected' => old('shop', $expense->int_data ?? null)])
	</select>
@endif
</x-ui.field>

<div class="grid gap-x-5 sm:grid-cols-2">
<x-ui.field label="使用日" for="date1">
	<input type="text" name="date1" value="{{ old('date1', $date) }}" id="date1" class="ui-input max-w-48" readonly="readonly" />
</x-ui.field>

<x-ui.field label="使用金額" for="price">
	<div class="flex items-center gap-2"><input type="text" name="price" id="price" class="ui-input max-w-48" inputmode="numeric" value="{{ old('price', $expense->float_data ?? null) }}" onKeyPress="return numbersonly(this, event)" onkeyup="replace_value(this)" onmouseover="replace_value(this)" onchange="replace_value(this)" />円</div>
</x-ui.field>
</div>

<x-ui.field label="使用目的" for="mokuteki">
	<input type="text" name="mokuteki" id="mokuteki" class="ui-input" value="{{ old('mokuteki', $expense->text_data ?? null) }}" />
</x-ui.field>

<x-slot:footer>
@if ($expense)
<input type="hidden" name="act" id="act" value="up" />
<input type="hidden" name="cd" id="cd" value="{{ $expense->cd }}" />
<x-ui.button variant="primary" type="submit" name="enter" id="revise" value="この内容で修正する">この内容で修正する</x-ui.button>
@else
<input type="hidden" name="act" id="act" value="new" />
<x-ui.button variant="primary" type="submit" name="enter" id="reivse" value="この内容で登録する">この内容で登録する</x-ui.button>
@endif
</x-slot:footer>
</x-ui.card>
</form>

@if ($paginator->count() > 0)
<x-ui.card title="経費一覧" flush>
<x-ui.table>
	<x-slot:head><tr>
		<th scope="col">使用日</th>
		<th scope="col">使用目的</th>
		<th scope="col" class="is-num">使用金額</th>
		@can('ventas.update')<th scope="col" class="w-24 text-center">修正</th>@endcan
		@can('ventas.delete')<th scope="col" class="w-24 text-center">削除</th>@endcan
	</tr></x-slot:head>
@foreach ($paginator as $data)
	<tr>
		<td class="tnum whitespace-nowrap">{{ $data->update_date }}</td>
		<td>{{ $data->text_data }}</td>
		<td class="is-num tnum">{{ number_format((float) $data->float_data) }}</td>
		@can('ventas.update')
		<td class="text-center"><x-ui.button size="sm" icon="pencil" :href="route('admin.ventas.expenses.index', ['cd' => $data->cd])">修正</x-ui.button></td>
		@endcan
		@can('ventas.delete')
		<td class="text-center"><x-ui.button size="sm" variant="danger" icon="trash" :onclick="'submitChk2(' . json_encode((string) $data->cd) . '); return false;'">削除</x-ui.button></td>
		@endcan
	</tr>
@endforeach
</x-ui.table>
</x-ui.card>

<form method="post" name="form_delete" id="form_delete" class="hidden" action="">
@csrf
<input type="hidden" name="delete_flg" id="delete" value="del">
<input type="hidden" name="cd" value="">
</form>

@php
    $page = $paginator->currentPage();
    $maxPage = $paginator->lastPage();
    $kensu = $paginator->perPage();
    $pageUrl = fn (int $p) => route('admin.ventas.expenses.index', ['page' => $p, 'kensu' => $kensu]);
@endphp
{{-- Misma lógica que admin.ventas.partials.page_control (戻る / ±2 / 次へ), con el marcado de x-ui.pager --}}
@if (($page != 1 && $kensu < $paginator->total()) || $maxPage > 1)
<nav class="ui-pager" aria-label="ページ">
@if ($page != 1 && $kensu < $paginator->total())<a href="{{ $pageUrl($page - 1) }}" rel="prev"><x-ui.icon name="chevron-left" :size="16" />戻る</a>@endif
@if ($maxPage > 1)
@for ($l = max(1, $page - 2); $l <= min($maxPage, $page + 2); $l++)
@if ($l == $page)<span aria-current="page">{{ $l }}</span>@else<a href="{{ $pageUrl($l) }}">{{ $l }}</a>@endif
@endfor
@endif
@if ($page < $maxPage)<a href="{{ $pageUrl($page + 1) }}" rel="next">次へ<x-ui.icon name="chevron-right" :size="16" /></a>@endif
</nav>
@endif

@else
<x-ui.card title="経費一覧"><x-ui.empty title="データがありません。" /></x-ui.card>
@endif
@endsection
