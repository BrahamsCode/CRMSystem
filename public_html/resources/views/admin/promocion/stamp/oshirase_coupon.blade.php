{{--
	クーポンお知らせ機能管理 — legacy: system/category3/stamp/oshirase_coupon.php
	Variables: $shops (make_shop_options: todas para master, solo la propia para el resto)
	El legacy mandaba el registro como query string sin codificar ("naiyou="+…): aquí jQuery codifica los datos.
	UI moderna (paso 1): x-ui.card/field/button; mismos #tb_shop_cd, #stampSelect (show/hide), #stamp_count,
	#changeStampSelectBtn y #couponArea (AJAX). popInline.css del legacy → inc/_estilos_popinline.
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', 'クーポンお知らせ機能管理' . ' - ' . $siteName)

@section('css')
@include('admin.promocion.inc._estilos_popinline')
@include('admin.promocion.inc._estilos_envio')
<style>
.oc-coupon { margin-bottom: 8px; border: 1px solid var(--crm-line); border-radius: var(--crm-radius-ctl); background: var(--crm-surface); }
.oc-coupon.is-selected { border-color: var(--crm-accent); background: var(--crm-accent-soft); }
.oc-coupon__check { display: flex; flex-direction: column; align-items: center; gap: 4px; padding: 12px; border-right: 1px solid var(--crm-line); font-size: 12px; font-weight: 700; color: var(--crm-accent-soft-fg); }
.oc-coupon dl { display: grid; grid-template-columns: 6em minmax(0, 1fr); gap: 4px 10px; margin: 0; padding: 10px 14px; font-size: 13px; }
.oc-coupon dt { color: var(--crm-muted); }
.oc-coupon dd { margin: 0; overflow-wrap: anywhere; }
.oc-preview { max-width: 22em; padding: 8px; border: 1px solid var(--crm-line-strong); border-radius: var(--crm-radius-ctl); }
.sampleDecoView { max-width: 22em; max-height: 120px; overflow: auto; font-size: 12.5px; }
</style>
@endsection

@section('js')
<script type="text/javascript" src="{{ asset('legacy/system/js/popInline.js') }}"></script>
<script type="text/javascript">
function submitChk(){
	var errorCheck = 0;
	var errorTxt = "";

	if($("#tb_shop_cd").val() == ""){
		errorCheck = 1;
		errorTxt += "お店が未選択です。\n";
	}
	if($("#stamp_count").val() == ""){
		errorCheck = 1;
		errorTxt += "スタンプ数が未入力です。\n";
	}else{
		if($("#stamp_count").val().match(/[^0-9]+/)){
			errorCheck = 1;
			errorTxt += "入力値が半角数字ではありません。\n";
		}
	}
	if($("#naiyou").val() == ""){
		errorCheck = 1;
		errorTxt += "メール内容が未入力です。\n";
	}
	if($(".couponMasterCheck:checked").length < 1){
		errorCheck = 1;
		errorTxt += "クーポンが未選択です。\n";
	}
	if(errorCheck == 1){
		alert(errorTxt);
		return false;
	}
	return true;
}

function oshiraseIni(){
	// 店舗選択のファンクション
	$("#tb_shop_cd").change(function(){
		changeShopSelect();
	});

	// スタンプ数選択のファンクション
	$("#changeStampSelectBtn").click(function(){
		changeStampSelect($(this).val());
	});
}

function changeShopSelect(){
	$("#couponArea").empty().hide();
	$("#stamp_count").val("");
	if ($("#tb_shop_cd").val() == "") {
		$("#stampSelect").hide();
	} else {
		$("#stampSelect").show();
	}
}

function changeStampSelect(){
	$("#couponArea").hide();
	$("#couponArea").load("{{ route('admin.promocion.stamps.oshirase.ajax') }}", {
		tb_shop_cd: $("#tb_shop_cd").val(),
		stamp_count: $("#stamp_count").val()
	});
	$("#couponArea").show();
}

function sendFunc(){
	if(!submitChk()){
		return false;
	}

	cfm = confirm("この内容で登録を行ってもよろしいですか？");
	if(!cfm){
		return false;
	}

	var couponMasterVal = "";
	for(var i=0; i<$(".couponMasterCheck:checked").length; i++){
		if(i != 0){
			couponMasterVal += ",";
		}
		couponMasterVal += $(".couponMasterCheck:checked:eq("+i+")").val();
	}

	$.ajax({
		type: "POST",
		url: "{{ route('admin.promocion.stamps.oshirase.store') }}",
		data: {
			tb_shop_cd: $("#tb_shop_cd").val(),
			stamp_count: $("#stamp_count").val(),
			naiyou: $("#naiyou").val(),
			coupon_master: couponMasterVal,
			hyouji_flg: $("#hyouji_flg").val()
		},
		success: function(msg){
			alert( msg );
			changeStampSelect();
		}
	});
}

$(document).ready(function() {
	$(".ac6").accordion('option', 'active', 0);
	window.scroll(0,0);

	$("#popCloseBtn").click(function(){
		window.parent.popUpWinClose("");
	});

	oshiraseIni();
});

function selectStampCount(valor) {
	$("#stamp_count").val(valor);
	$("#changeStampSelectBtn").click();
}
</script>
@endsection

@section('content')
<x-ui.card title="クーポンお知らせ設定登録">

<form action="{{ route('admin.promocion.stamps.oshirase.store') }}" method="post" name="form1" id="form" class="form" onsubmit="return submitChk()">
@csrf

<div class="flex flex-wrap items-end gap-3">
<x-ui.field label="店舗選択" for="tb_shop_cd" required class="mb-0 min-w-[220px] max-w-md flex-1">
<select name="tb_shop_cd" id="tb_shop_cd" class="selectBox ui-select">
<option value="">▼店舗選択</option>
@foreach ($shops as $shop)
<option value="{{ $shop->cd }}" >{{ $shop->kaishamei }}</option>
@endforeach
</select>
</x-ui.field>

<div id="stampSelect" style="display: none;">
<x-ui.field label="スタンプ数" for="stamp_count" required class="mb-0">
<div class="flex items-center gap-2">
<select name="stamp_count" id="stamp_count" class="ui-select w-auto">
<option value="">設定済み一覧</option>
@for ($i = 1; $i <= 500; $i++)
<option value="{{ $i }}">{{ $i }}</option>
@endfor
</select>
<x-ui.button id="changeStampSelectBtn" value="表示" icon="search">表示</x-ui.button>
</div>
</x-ui.field>
</div>
</div>

<div id="couponArea" class="mt-5"></div>

</form>
</x-ui.card>
@endsection
