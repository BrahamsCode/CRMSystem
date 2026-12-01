{{--
    Legacy: system/category1/karute_menu/karute_waribiki.php (割引管理).
    Variables:
      $item      ?Discount          割引 que se edita (?cd=) o null en el alta
      $shopCd    ?int               tienda de la pantalla (master: ?shop=; si no, la de la sesión); null = sin elegir
      $shopName  ?string            tb_shop.kaishamei de $shopCd (null si -1)
      $isMaster  bool               rank master: selector de tiendas
      $shops     Collection<Shop>   opciones de make_shop_options() (solo master)
    UI moderna (S4 en préstamo de S2): x-ui.card/field/table; mismos names e ids, form1/shop_select/form_<cd>,
    submitChk/submitChk2/statusControl y .tableDisp (lista por AJAX).
--}}
@use('App\Services\Customers\LegacyPlain')
@extends('layouts.legacy')

@section('title', '割引管理 - ' . $siteName)

@section('menu', 'clientes')

@section('js')
<script type="text/javascript" src="{{ asset('legacy/system/js/ajaxupload-3.5.js') }}"></script>
<script type="text/javascript">
<!--

$(document).ready(function() {

	$(".ac4").accordion('option', 'active', 0);

	//店舗選択
	$("#shop").change(function(){

		document.shop_select.submit();

	});

	//一覧をajaxでロードする処理
	statusControl("");

});

function submitChk() {

	var errorMess = "";
	var errorFlg = 0;

	if(document.form1.name.value == ""){
		errorMess += "「名称」が未入力です。";
		errorFlg = 1;
	}

	if(document.form1.value.value == ""){
		errorMess += "「割引額」が未入力です。";
		errorFlg = 1;
	}

	if(errorFlg == 1){
		alert(errorMess);
		return false;
	}else{
		var flg = confirm ( "この内容で登録してもよろしいですか？\n\n書き直す場合は['キャンセル']ボタンを押して下さい");
		return flg;
	}

} // function submitChk () --- END

function submitChk2(val) {

	element = eval("document.form_" + val);

	var flg = confirm ( "削除してもよろしいですか？\n\n削除しない場合は['キャンセル']ボタンを押して下さい");

	if(flg) element.submit();

} // function submitChk2(val) --- END

function statusControl(shop_cd, type, target_cd, vl) {

	$(".tableDisp").load("{{ route('legacy.ventas.discount-list') }}",{

		shop_cd: "{{ $shopCd }}",
		send_type: type,
		send_targetCd: target_cd,
		send_vl: vl

	});

} // function statusControl(shop_cd, type, target_cd, vl) --- END

@include('admin.ventas.partials.numbersonly')

-->
</script>
@endsection

@section('content')
<x-ui.card title="割引管理" :description="$isMaster ? '※登録・閲覧したい店舗を選択してください。' : null" class="max-w-3xl">
@if (! $isMaster)
<p>{{ LegacyPlain::text($shopName) }}</p>
@else
<form action="{{ route('admin.ventas.discounts.index') }}" method="get" name="shop_select">
<x-ui.field label="店舗" for="shop" class="mb-0">
<select name="shop" id="shop" class="ui-select max-w-sm">
@include('admin.ventas.partials.shop_options', ['selected' => $shopCd])
</select>
</x-ui.field>
</form>
@endif
</x-ui.card>

@if ($shopCd)
<form method="post" name="form1" id="form1" class="form" action="{{ $item ? route('admin.ventas.discounts.update', $item->cd) : route('admin.ventas.discounts.store') }}" onsubmit="return submitChk()">
@csrf
<x-ui.card :title="$shopCd === -1 ? '全店舗用' : $shopName" description="割引登録情報" class="max-w-3xl">

@if ($errors->any())
<x-ui.alert variant="danger" class="mb-4">{{ implode('', $errors->all()) }}</x-ui.alert>
@endif

<x-ui.field label="名称" for="name" required :error="false">
	<input type="text" name="name" id="name" class="ui-input" value="{{ old('name', $item?->name) }}" />
</x-ui.field>

<x-ui.field label="割引額" for="value" required :error="false">
	@php $type = (string) old('type', $item?->type); @endphp
	<div class="flex items-center gap-2">
	<input type="text" name="value" id="value" class="ui-input max-w-48" inputmode="numeric" onKeyPress="return numbersonly(this, event)" onkeyup="replace_value(this)" onmouseover="replace_value(this)" onchange="replace_value(this)" value="{{ old('value', $item?->value) }}" />
	<select name="type" id="type" class="ui-select w-auto" aria-label="単位">
	<option value="1"@if ($type === '1') selected="selected"@endif>％</option>
	<option value="2"@if ($type === '2') selected="selected"@endif>円</option>
	</select>
	</div>
</x-ui.field>

<x-ui.field label="歩合適用">
	@php $buaiFlg = (string) old('buai_flg', $item?->buai_flg); @endphp
	<div class="flex flex-col gap-2 py-1">
	<x-ui.radio name="buai_flg" id="buai_flg_1" value="1" class="checkBtn" label="割引額を歩合に含む" :checked="$buaiFlg === '1' || $buaiFlg === ''" />
	<x-ui.radio name="buai_flg" id="buai_flg_2" value="2" class="checkBtn" label="割引額を歩合に含まない" :checked="$buaiFlg === '2'" />
	</div>
</x-ui.field>

<x-slot:footer>
<input type="hidden" name="tb_shop_cd" value="{{ $shopCd }}" />
@if ($item)
<input type="hidden" name="act" id="act" value="up" />
<input type="hidden" name="cd" id="cd" value="{{ $item->cd }}" />
<x-ui.button variant="primary" type="submit" name="enter" id="revise" value="この内容で修正する">この内容で修正する</x-ui.button>
@else
<input type="hidden" name="act" id="act" value="new" />
<x-ui.button variant="primary" type="submit" name="enter" id="reivse" value="この内容で登録する">この内容で登録する</x-ui.button>
@endif
</x-slot:footer>
</x-ui.card>
</form>

{{-- statusControl() carga aquí admin.ventas.discounts_list por AJAX --}}
<x-ui.card flush><div class="tableDisp"></div></x-ui.card>
@endif
@endsection
