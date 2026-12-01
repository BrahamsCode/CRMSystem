{{-- 店舗新規登録 / 店舗登録情報 修正: system/category0/shop/shop_new.php, y shop_new_confirm.php con errores
     (mismo formulario con las celdas marcadas class="Ng" y los mensajes de error_check.php).
     UI moderna (x-ui.*, 2026-12-01; S5 en préstamo): tarjeta con un .ui-field por par th/td (las filas ocultas con
     $hide siguen ocultas); mismos nombres, ids, marcas .Ng, mensajes, ayudas y JS (zip, datepicker, maskedinput). --}}
@php
    $check ??= null;
    $ng = fn ($f) => $check ? $check->ng($f) : '';
    $msg = fn ($f) => $check ? $check->messages($f) : '';
    $hide = $extShop ? " style='display: none'" : '';
    $v = fn ($f) => $data[$f] ?? '';
    $heading = $shopCd ? '店舗登録情報 修正' : '店舗新規登録';
    // Como el legacy: vacío o 0 terminan seleccionando las 10
    $startHour = (string) $v('start_work_time1');
    $hourSelected = $startHour !== '' && $startHour !== '0' ? (int) $startHour : 10;
@endphp
@extends('layouts.legacy')

@section('title', $heading . ' - ' . $siteName)

@section('menu', 'base')

@section('css')
<link rel="stylesheet" type="text/css" href="/system/plugin/ui-datepicker/ui.datepicker.css" />
@endsection

@section('js')
<script type="text/javascript" src="/system/plugin/ui-datepicker/ui.datepicker-ja.js"></script>
<script type="text/javascript">
$(document).ready(function() {
	$(".ac2").accordion('option', 'active', 0);

	$("#zip").mask("9999999",{placeholder:""});

	$("#zip_search").click(function() {
		$("#add").attr("value","");
		zip = $("#zip").attr("value");
		$.getJSON("zip.php",{
						zip: zip
		}, change_addr)
	});

@unless ($check)
	$( "input[name=new_store_start_date]" ).datepicker();
	$( "input[name=new_store_end_date]" ).datepicker();
@endunless
});

</script>

<script type="text/javascript" src="../../js/jquery.maskedinput-1.2.2.js"></script>

<script type="text/javascript">
function change_addr(data) {
		$("#pref").attr("value",data.zip_name);
		$("#add").attr("value",data.town_name);
		$("#add_kana").attr("value",data.town_name_kana);
}
</script>
@endsection

@section('content')
<x-ui.page-header :title="$heading">
<p class="ui-page-header__desc"><span class="attention">※</span>マークがある項目は、必須項目です。（空白にはしないで下さい）</p>
</x-ui.page-header>

<form method="post" name="form1" id="form1" class="form" action="shop_new_confirm.php">

<x-ui.card title="店舗情報" class="mb-5">
<div class="ui-grid op-form">
	<div class="ui-field"><span class="ui-field__label"><label for="kaishamei_kana">会社名/屋号（カナ）</label></span><div{!! $ng('kaishamei_kana') !!}><div class="op-form__ctl"><input type="text" name="kaishamei_kana" id="kaishamei_kana" class="writeArea inputSmall" value="{{ $v('kaishamei_kana') }}" />
		{!! \App\Support\LegacyHtml::tooltip(6) !!}{!! $msg('kaishamei_kana') !!}
		</div></div></div>
	<div class="ui-field"><span class="ui-field__label"><label for="kaishamei">会社名/屋号<em>※</em></label></span><div{!! $ng('kaishamei') !!}><div class="op-form__ctl"><input type="text" name="kaishamei" id="kaishamei" class="writeArea" value="{{ $v('kaishamei') }}">
		{!! \App\Support\LegacyHtml::tooltip(5) !!}{!! $msg('kaishamei') !!}
		</div></div></div>
	<div class="ui-field"><span class="ui-field__label">店舗グループ</span><div class="op-form__ctl">
			@if (! count($categories))
				店舗グループの設定がありません。
				<input type="hidden" name="shop_category_cd" value="0">
			@else
				<select name="shop_category_cd" id="shop_category_cd" class="selectBox">
					<option value="0">---</option>
					@foreach ($categories as $cd => $title)
						<option value="{{ $cd }}"@if ((string) $v('shop_category_cd') === (string) $cd) selected @endif>{{ $title }}</option>
					@endforeach
				</select>
			@endif
		</div></div>
	<div class="ui-field"><span class="ui-field__label">エリア情報</span><div class="op-form__ctl">
			<select name="area_cd" id="area_cd" class="selectBox">
				<option value="">---</option>
				{!! \App\Support\LegacyHtml::areaOptions($v('area_cd')) !!}
			</select>
		</div></div>
	<div class="ui-field op-form__wide"><span class="ui-field__label">ステイタス</span><div{!! $ng('status') !!}><div class="op-form__ctl">
			<div style="display: inline-block; margin-right: 20px;">
				<label>
					<input type="radio" name="is_closed" value="1" {!! (int) $v('is_closed') === 1 ? "checked='checked'" : '' !!}> 閉店済み
				</label>
				<label>
					<input type="radio" name="is_closed" value="0" {!! (int) $v('is_closed') !== 1 ? "checked='checked'" : '' !!}> 営業中
				</label>
			</div>
			<label>
				<input type="checkbox" name="is_new_store" value="1" {!! (int) $v('is_new_store') === 1 ? "checked='checked'" : '' !!}> 新店フラグ
			</label>
			対象期間 <input type="text" name="new_store_start_date" value="{{ $v('new_store_start_date') }}" style="width:100px"> ～
			<input type="text" name="new_store_end_date" value="{{ $v('new_store_end_date') }}" style="width:100px">
			{!! $msg('status') !!}
		</div></div></div>
	<div class="ui-field"><span class="ui-field__label"><label for="zip">郵便番号</label></span><div{!! $ng('zip') !!}><div class="op-form__ctl"><input type="text" name="zip" id="zip" class="inputS" value="{{ $v('zip') }}" style="ime-mode: disabled;" />&nbsp;
		<input type="button" name="zip_search" id="zip_search" class="ui-btn ui-btn--sm" value="住所検索" />{!! $msg('zip') !!}</div></div></div>
	<div class="ui-field"><span class="ui-field__label">都道府県</span><div class="op-form__ctl"><select name="pref" id="pref" class="selectBox">
		{!! \App\Support\LegacyHtml::prefOptions($v('pref')) !!}
		</select></div></div>
	<div class="ui-field"><span class="ui-field__label"><label for="add"><small>市区町村(カナ)</small></label></span><div{!! $ng('add_kana') !!}><div class="op-form__ctl"><input type="text" name="add_kana" id="add_kana" class="writeArea inputSmall" value="{{ $v('add_kana') }}" />
		{!! \App\Support\LegacyHtml::tooltip(41) !!}{!! $msg('add_kana') !!}
		</div></div></div>
	<div class="ui-field"><span class="ui-field__label"><label for="add">市区町村</label></span><div class="op-form__ctl"><input type="text" name="add" id="add" class="writeArea" value="{{ $v('add') }}" />
		{!! \App\Support\LegacyHtml::tooltip(40) !!}
		</div></div>
	<div class="ui-field op-form__wide"><span class="ui-field__label"><label for="add_number">丁目・番地</label></span><div class="op-form__ctl"><input type="text" name="add_number" id="add_number" class="inputM" value="{{ $v('add_number') }}" />
		{!! \App\Support\LegacyHtml::tooltip(2) !!}
		</div></div>
	<div class="ui-field"><span class="ui-field__label"><label for="add_build_kana"><small>マンション・ビル名(カナ)</small></label></span><div{!! $ng('add_build_kana') !!}><div class="op-form__ctl"><input type="text" name="add_build_kana" id="add_build_kana" class="writeArea inputSmall" value="{{ $v('add_build_kana') }}" />
		{!! \App\Support\LegacyHtml::tooltip(11) !!}{!! $msg('add_build_kana') !!}
		</div></div></div>
	<div class="ui-field"><span class="ui-field__label"><label for="add_build">マンション・ビル名</label></span><div class="op-form__ctl"><input type="text" name="add_build" id="add_build" class="writeArea" value="{{ $v('add_build') }}" />
		{!! \App\Support\LegacyHtml::tooltip(10) !!}
		</div></div>
	<div class="ui-field"><span class="ui-field__label"><label for="tel">電話番号</label></span><div{!! $ng('tel') !!}><div class="op-form__ctl"><input type="text" name="tel" id="tel" class="inputM" value="{{ $v('tel') }}" style="ime-mode: disabled;" />
		{!! \App\Support\LegacyHtml::tooltip(0) !!}{!! $msg('tel') !!}
		</div></div></div>

		<div class="ui-field"><span class="ui-field__label"><label for="fax">ファックス番号</label></span><div{!! $ng('fax') !!}><div class="op-form__ctl"><input type="text" name="fax" id="fax" class="inputM" value="{{ $v('fax') }}" style="ime-mode: disabled;" />
		{!! \App\Support\LegacyHtml::tooltip(0) !!}{!! $msg('fax') !!}
		</div></div></div>
	@if ((string) $admin->application_use_flg === '1')
	<div class="ui-field"><span class="ui-field__label"><label for="mycolle_tel">マイコレ検索用電話番号</label></span><div{!! $ng('mycolle_tel') !!}><div class="op-form__ctl"><input type="text" name="mycolle_tel" id="mycolle_tel" class="inputM" value="{{ $v('mycolle_tel') }}" style="ime-mode: disabled;" />
		{!! \App\Support\LegacyHtml::tooltip(0) !!}{!! $msg('mycolle_tel') !!}
		</div></div></div>
	@endif
	<div class="ui-field op-form__wide"><span class="ui-field__label"><label for="shop_url">店舗ホームページアドレス</label></span><div{!! $ng('shop_url') !!}><div class="op-form__ctl"><input type="text" name="shop_url" id="shop_url" class="writeArea" value="{{ $v('shop_url') !== '' || $check ? $v('shop_url') : 'http://' . request()->getHost() . '/hp/m/' }}" style="ime-mode: disabled;" />{!! $msg('shop_url') !!}</div></div></div>
	<div class="ui-field op-form__wide"><span class="ui-field__label"><label for="email">お問い合わせ用メールアドレス<em>※</em></label></span><div{!! $ng('email') !!}><div class="op-form__ctl"><input type="text" name="email" id="email" class="writeArea" value="{{ $v('email') }}" style="ime-mode: disabled;" /><br />このアドレスがお問い合わせ用のメールアドレスになります。{!! $msg('email') !!}</div></div></div>
	<div{!! $hide !!} class="ui-field"><span class="ui-field__label"><label for="tantou_kana"><small>責任者(カナ)</small></label></span><div{!! $ng('tantou_kana') !!}><div class="op-form__ctl"><input type="text" name="tantou_kana" id="tantou_kana" class="inputL inputSmall" value="{{ $v('tantou_kana') }}" />
		{!! \App\Support\LegacyHtml::tooltip(4) !!}{!! $msg('tantou_kana') !!}
		</div></div></div>
	<div{!! $hide !!} class="ui-field"><span class="ui-field__label"><label for="tantou">責任者<em>※</em></label></span><div{!! $ng('tantou') !!}><div class="op-form__ctl"><input type="text" name="tantou" id="tantou" class="inputL" value="{{ $v('tantou') }}" />
		{!! \App\Support\LegacyHtml::tooltip(3) !!}{!! $msg('tantou') !!}
		</div></div></div>
	<div{!! $hide !!} class="ui-field"><span class="ui-field__label"><label for="kyuyo_marume">給与丸め</label></span><div class="op-form__ctl"><select name="kyuyo_marume" id="kyuyo_marume" class="selectBox" />

		<option value="15"@if ((string) $v('kyuyo_marume') === '15') selected="selected"@endif>15</option>
		<option value="30"@if ((string) $v('kyuyo_marume') === '30') selected="selected"@endif>30</option>
		</select>分
		</div></div>
	<div{!! $hide !!} class="ui-field"><span class="ui-field__label"><label for="start_work_time1">始業時間</label></span><div class="op-form__ctl"><select name="start_work_time1" id="start_work_time1" class="selectBox" />
		@for ($i = 0; $i <= 23; $i++)
			<option value="{{ $i }}"@if ($i === $hourSelected) selected="selected"@endif>{{ $i }}</option>
		@endfor
		</select>時
		<select name="start_work_time2" id="start_work_time2" class="selectBox" />
		@for ($i = 0; $i <= 6; $i++)
			<option value="{{ $i }}0"@if ((string) $v('start_work_time2') === $i . '0') selected="selected"@endif>{{ $i }}0</option>
		@endfor
		</select>分
		</div></div>

		<div{!! $hide !!} class="ui-field"><span class="ui-field__label"><label for="break_time">休憩時間</label></span><div class="op-form__ctl"><select name="break_time" id="break_time" class="selectBox" />
		@php $breakSelected = in_array((string) $v('break_time'), array_map(fn ($i) => $i . '0', range(0, 18)), true) ? (string) $v('break_time') : '60'; @endphp
		@for ($i = 0; $i <= 18; $i++)
			<option value="{{ $i }}0"@if ($breakSelected === $i . '0') selected="selected"@endif>{{ $i }}0</option>
		@endfor
		</select>分
		</div></div>
	<div{!! $hide !!} class="ui-field"><span class="ui-field__label"><label for="shiire_id">仕入れID</label></span><div class="op-form__ctl"><input type="text" name="shiire_id" id="shiire_id" class="inputM" value="{{ $v('shiire_id') }}" style="ime-mode: disabled;" />{!! $msg('shiire_id') !!}</div></div>
		<div{!! $hide !!} class="ui-field"><span class="ui-field__label"><label for="shiire_pass">仕入れパスワード</label></span><div class="op-form__ctl"><input type="text" name="shiire_pass" id="shiire_pass" class="inputM" value="{{ $v('shiire_pass') }}" style="ime-mode: disabled;" />{!! $msg('shiire_pass') !!}</div></div>
	<div{!! $hide !!} class="ui-field"><span class="ui-field__label"><label for="latitude">緯度</label></span><div class="op-form__ctl"><input type="text" name="latitude" id="latitude" class="inputM" value="{{ $v('latitude') }}" style="ime-mode: disabled;" /></div></div>
		<div{!! $hide !!} class="ui-field"><span class="ui-field__label"><label for="longitude">経度</label></span><div class="op-form__ctl"><input type="text" name="longitude" id="longitude" class="inputM" value="{{ $v('longitude') }}" style="ime-mode: disabled;" /></div></div>
	@if ((string) $admin->application_use_flg === '1' && (string) $admin->beacon_use_flg === '1')
	@foreach (['beacon_visiting_area' => '来店用ビーコン距離', 'beacon_accounting_area' => '会計用ビーコン距離'] as $field => $label)
	<div class="ui-field op-form__wide"><span class="ui-field__label"><label for="{{ $field }}">{{ $label }}</label></span><div class="op-form__ctl">
			<select name="{{ $field }}">
				@foreach (\App\Services\Base\ShopService::BEACON_AREAS as $val)
					<option value="{{ $val }}"@if ((string) $val === (string) $v($field)) selected @endif>{{ $val > 0 ? $val / 100 : '至近距離' }}</option>
				@endforeach
			</select> m以内 <small style="font-size: 11px">(メートル以内)<br>
			※設定される値は目安となります。お客様の設置環境に合わせた設定をお願いいたします。</small>
		</div></div>
	@endforeach
	@endif

</div>
</x-ui.card>


<div class="btnBox flex justify-end">
<input type="hidden" name="shop_cd" id="shop_cd" class="btn" value="{{ $shopCd }}">
@if ($check)<input type="hidden" name="act" id="enter" class="btn" value="up">@endif
<input type="submit" name="enter" id="enter" class="btn ui-btn ui-btn--primary" value="この内容で確認する">
</div>

</form>

@endsection
