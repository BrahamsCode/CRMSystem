{{--
    Legacy: system/category9/yoyaku/setsubi_new.php (設備管理, ventana emergente sin yoyaku_navi).
    Variables:
      $facility    ?Facility          設備 que se edita (?cd=) o null en el alta
      $shopCd      ?int               tienda de la pantalla; null = master sin tienda elegida
      $shopName    ?string            tb_shop.kaishamei de $shopCd
      $isMaster    bool               rank master: muestra el selector de tiendas
      $shops       Collection<Shop>   opciones de make_shop_options() sin 全店舗 (solo master)
      $facilities  Collection<Facility>  設備 de la tienda (orden cd)
    UI moderna (paso 1, S3 en préstamo de S2): x-ui.card/field/table/button; mismos shop_select (#shop), form1 (submitChk),
    deleteChk y facilitiesDeleteForm.
--}}
@use('App\Services\Customers\LegacyPlain')
@extends('layouts.legacy-popup')

@section('title', '設備管理')

@section('css')
@include('admin.reservas.settings._estilos')
@endsection

@section('js')
<script type="text/javascript" src="{{ asset('legacy/system/js/scrollsmoothly.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/js/iepngfix.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/js/default.js') }}"></script>

<script type="text/javascript" src="{{ asset('legacy/system/js/jquery.alerts.js') }}"></script>

<script type="text/javascript">
$(document).ready(function() {

	$("#shop").change(function(){
		document.shop_select.submit();
	});

	//閉じるボタンの挙動
	$(".popCloseBtn").click(function(){
		window.parent.popUpWinClose("");
	});

});



function submitChk () {

	var errorMess = "";

	if (document.form1.name.value == "") errorMess += "「名称」が未入力です。\n";
	if (document.form1.quantity.value == "") errorMess += "「数量」が未入力です。\n";

	if (!document.form1.quantity.value.match(/^[1-9][0-9]*$/)) errorMess += "「数量」半角数字で入力してください。\n"

	if (errorMess != "") {
		jAlert(errorMess, "警告");
	} else {
		jConfirm ( "この内容で登録してもよろしいですか？\n\n書き直す場合は['キャンセル']ボタンを押して下さい", "設備登録", function(ret) {
			if (ret) document.form1.submit();
		});
	}

	return false;

}


// Legacy: location.href='./setsubi_register.php?shop_cd=..&cd=..&act=delete' (GET).
// Ahora envía el formulario oculto facilitiesDeleteForm (DELETE + CSRF) a admin.reservas.facilities.destroy.
function deleteChk (cd) {
	if ( typeof(cd)=="undefined" || cd == "" ) return false;

	jConfirm ( "削除してもよろしいですか？\n\n削除しない場合は['キャンセル']ボタンを押して下さい", "設備削除", function(ret) {
		if (ret) {
			document.facilitiesDeleteForm.action = @json(route('admin.reservas.facilities.destroy', '__CD__')).replace('__CD__', cd);
			document.facilitiesDeleteForm.submit();
		}
	});

}


</script>

<script type="text/javascript" src="{{ asset('legacy/system/js/ajaxupload-3.5.js') }}"></script>
@endsection

@section('content')
@if ($isMaster)
<x-ui.card class="mb-4">
<form action="{{ route('admin.reservas.facilities.index') }}" method="get" name="shop_select">
<x-ui.field label="店舗" for="shop" help="※登録・閲覧したい店舗を選択してください。" class="mb-0">
<select name="shop" id="shop" class="ui-select">
<option value="">▼店舗選択</option>
@foreach ($shops as $shop)
<option value="{{ $shop->cd }}" @selected((string) $shopCd === (string) $shop->cd)>{{ LegacyPlain::text($shop->kaishamei) }}</option>
@endforeach
</select>
</x-ui.field>
</form>
</x-ui.card>
@endif

@if ($shopCd)
<x-ui.card :title="$shopName" class="mb-4">
@if ($errors->any())
<x-ui.alert variant="danger" class="mb-4">@foreach ($errors->all() as $error){{ $error }}<br />@endforeach</x-ui.alert>
@endif

<form method="post" name="form1" id="form1" class="form" action="{{ $facility ? route('admin.reservas.facilities.update', $facility->cd) : route('admin.reservas.facilities.store') }}">
@csrf
@if ($facility) @method('PUT') @endif

<x-ui.section title="設備登録情報" :level="3">
<table class="tableBox rs-table is-stack">
	<tr>
	<th>名称<span class="attention">※</span></th>
	<td><input type="text" name="name" class="inputL ui-input" value="{{ old('name', $facility?->name) }}" /></td>
	</tr>
	<tr>
	<th>数量<span class="attention">※</span></th>
	<td><input type="text" name="quantity" class="inputS ui-input w-[8em]" value="{{ old('quantity', $facility?->quantity) }}" style="ime-mode:disabled;" maxlength="5" />
	<p class="rs-note mt-1">※半角数字で入力してください。</p></td>
	</tr>
</table>
</x-ui.section>

<div class="rs-actions">
	<input type="hidden" name="act" id="act" value="register" />
	<input type="hidden" name="cd" id="cd" value="{{ $facility?->cd }}" />
	<input type="hidden" name="shop_cd" value="{{ $shopCd }}" />
	<x-ui.button variant="primary" name="enter" id="revise" :value="'この内容で' . ($facility ? '修正' : '登録') . 'する'" onclick="submitChk()" icon="check">この内容で{{ $facility ? '修正' : '登録' }}する</x-ui.button>
</div>
</form>
</x-ui.card>

<x-ui.card :title="$shopName . ' 設備一覧'" flush class="mb-0">
<div class="tableDisp wordBreakAll">
@if ($facilities->isNotEmpty())
<div class="ui-table-wrap">
	<table class="ui-table">
		<thead>
		<tr>
			<th scope="col">名前</th>
			<th scope="col" class="is-num">数量</th>
			<th scope="col"><span class="sr-only">修正</span></th>
			<th scope="col"><span class="sr-only">削除</span></th>
		</tr>
		</thead>
		<tbody>
@foreach ($facilities as $item)
		<tr>
			<td>{{ $item->name }}</td>
			<td class="is-num">{{ $item->quantity }}</td>
			<td><button type="button" class="ui-btn ui-btn--sm" value="修正" onclick="location.href='{{ route('admin.reservas.facilities.index', ['cd' => $item->cd]) }}';">修正</button></td>
			<td><button type="button" class="ui-btn ui-btn--sm ui-btn--danger" value="削除" onclick="deleteChk({{ $item->cd }})">削除</button></td>
		</tr>
@endforeach
		</tbody>
	</table>
</div>
@else
<x-ui.empty icon="inbox" title="登録データがありません。" />
@endif
</div>

<form method="post" name="facilitiesDeleteForm" class="displayNone" action="">
@csrf
@method('DELETE')
<input type="hidden" name="shop_cd" value="{{ $shopCd }}" />
</form>
</x-ui.card>
@endif
@endsection
