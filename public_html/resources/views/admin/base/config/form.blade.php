{{-- 基本情報確認・変更: system/category0/config/config.php (y config_confirm.php con errores).
     Con $setup: 基本情報登録 de primer acceso (system/config.php), sin menú ni ホームページ情報.
     UI moderna (x-ui.*, 2026-12-01; S5 en préstamo): cada fieldset es una tarjeta y cada par th/td un .ui-field; mismos nombres, ids, marcas .Ng, mensajes, ayudas y JS (zip, maskedinput). --}}
@php
    $ng = fn ($f) => $check ? $check->ng($f) : '';
    $msg = fn ($f) => $check ? $check->messages($f) : '';
    $v = fn ($f) => $data[$f] ?? '';
    $tip = fn ($n) => \App\Support\LegacyHtml::tooltip($n);
    $hour = (string) $v('start_work_time1');
@endphp
@extends('layouts.legacy')

@section('title', $setup ? '基本情報登録 - ' . $siteName : '基本情報登録 -総合業務管理システム-')

@if ($setup)
@section('top_page', '1')
@else
@section('menu', 'base')
@endif

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac1").accordion('option', 'active', 0);

	$("#zip").mask("9999999",{placeholder:""});

	$("#zip_search").click(function() {
		$("#add").attr("value","");
		zip = $("#zip").attr("value");
		$.getJSON("{{ $setup ? 'category0/config/zip.php' : 'zip.php' }}",{
						zip: zip
		}, change_addr)
	});
});

</script>
<script type="text/javascript" src="/system/js/jquery.maskedinput-1.2.2.js"></script>

<script type="text/javascript">
function change_addr(data) {
		$("#pref").attr("value",data.zip_name);
		$("#add").attr("value",data.town_name);
		$("#add_kana").attr("value",data.town_name_kana);
}
</script>
@endsection

@section('content')
<x-ui.page-header :title="$setup ? '基本情報登録' : '基本情報確認・変更'">
<p class="ui-page-header__desc"><span class="attention">※</span>マークがある項目は、必須項目です。（空白にはしないで下さい）</p>
</x-ui.page-header>

<form method="post" name="form1" id="form1" class="form" action="config_confirm.php">

<section class="ui-card mb-5"><header class="ui-card__head"><div><h2 class="ui-card__title">会社情報</h2></div></header><div class="ui-card__body">
<div class="ui-grid op-form">
		<div class="ui-field"><span class="ui-field__label"><label for="kaishamei_kana"><small>会社名/屋号(カナ)</small></label></span><div{!! $ng('kaishamei_kana') !!}><div class="op-form__ctl"><input type="text" name="kaishamei_kana" id="kaishamei_kana" class="writeArea inputSmall" value="{{ $v('kaishamei_kana') }}" />
		{!! $tip(8) !!}{!! $msg('kaishamei_kana') !!}
		</div></div></div>
		<div class="ui-field"><span class="ui-field__label"><label for="kaishamei">会社名/屋号<em>※</em></label></span><div{!! $ng('kaishamei') !!}><div class="op-form__ctl"><input type="text" name="kaishamei" id="kaishamei" class="writeArea" value="{{ $v('kaishamei') }}" />
		{!! $tip(7) !!}{!! $msg('kaishamei') !!}
		</div></div></div>
		<div class="ui-field"><span class="ui-field__label"><label for="daihyoushamei_kana"><small>代表者名(カナ)</small></label></span><div{!! $ng('daihyoushamei_kana') !!}><div class="op-form__ctl"><input type="text" name="daihyoushamei_kana" id="daihyoushamei_kana" class="writeArea inputSmall" value="{{ $v('daihyoushamei_kana') }}" />
		{!! $tip(4) !!}{!! $msg('daihyoushamei_kana') !!}
		</div></div></div>
		<div class="ui-field"><span class="ui-field__label"><label for="daihyoushamei">代表者名</label></span><div class="op-form__ctl"><input type="text" name="daihyoushamei" id="daihyoushamei" class="writeArea" value="{{ $v('daihyoushamei') }}" />
		{!! $tip(3) !!}
		</div></div>
		<div class="ui-field"><span class="ui-field__label"><label for="toukibi">登記年月日</label></span><div{!! $ng('toukibi') !!}><div class="op-form__ctl"><input type="text" name="toukibi" id="toukibi" class="inputM" value="{{ $v('toukibi') }}" />
		{!! $tip(12) !!}{!! $msg('toukibi') !!}
		</div></div></div>
		<div class="ui-field"><span class="ui-field__label">業種</span><div class="op-form__ctl">
		<select name="gyoushu">
		<option value="">▼業種選択</option>
		@foreach (\App\Services\Base\OfficeService::GYOUSHU as $g)
		<option value="{{ $g }}" @if ((string) $v('gyoushu') === $g) selected="selected" @endif>{{ $g }}</option>
		@endforeach
		</select>
		</div></div>
		<div class="ui-field"><span class="ui-field__label"><label for="zip">郵便番号</label></span><div{!! $ng('zip') !!}><div class="op-form__ctl"><input type="text" name="zip" id="zip" class="inputS" value="{{ $v('zip') }}"/>&nbsp;
		<input type="button" name="zip_search" id="zip_search" value="住所検索" />
		{!! $tip(0) !!}{!! $msg('zip') !!}
		</div></div></div>
		<div class="ui-field"><span class="ui-field__label">都道府県</span><div class="op-form__ctl"><select name="pref" id="pref" class="selectBox">
		{!! \App\Support\LegacyHtml::prefOptions($v('pref')) !!}</select>
		</div></div>
		<div class="ui-field"><span class="ui-field__label"><label for="add_kana"><small>市区町村(カナ)</small></label></span><div{!! $ng('add_kana') !!}><div class="op-form__ctl"><input type="text" name="add_kana" id="add_kana" class="writeArea inputSmall" value="{{ $v('add_kana') }}" />
		{!! $tip(41) !!}{!! $msg('add_kana') !!}
		</div></div></div>
		<div class="ui-field"><span class="ui-field__label"><label for="add">市区町村</label></span><div class="op-form__ctl"><input type="text" name="add" id="add" class="writeArea" value="{{ $v('add') }}" />
		{!! $tip(40) !!}
		</div></div>
		<div class="ui-field op-form__wide"><span class="ui-field__label"><label for="add_number">丁目・番地</label></span><div class="op-form__ctl"><input type="text" name="add_number" id="add_number" class="inputL" value="{{ $v('add_number') }}" />
		{!! $tip(2) !!}
		</div></div>
		<div class="ui-field"><span class="ui-field__label"><label for="add_build_kana"><small>マンション・ビル名(カナ)</small></label></span><div{!! $ng('add_build_kana') !!}><div class="op-form__ctl"><input type="text" name="add_build_kana" id="add_build_kana" class="writeArea inputSmall" value="{{ $v('add_build_kana') }}" />
		{!! $tip(11) !!}{!! $msg('add_build_kana') !!}
		</div></div></div>
		<div class="ui-field"><span class="ui-field__label"><label for="add_build">マンション・ビル名</label></span><div class="op-form__ctl"><input type="text" name="add_build" id="add_build" class="writeArea" value="{{ $v('add_build') }}" />
		{!! $tip(10) !!}
		</div></div>
		<div class="ui-field"><span class="ui-field__label"><label for="tel">電話番号</label></span><div{!! $ng('tel') !!}><div class="op-form__ctl"><input type="text" name="tel" id="tel" class="inputM" value="{{ $v('tel') }}" />
		{!! $tip(0) !!}{!! $msg('tel') !!}
		</div></div></div>
		<div class="ui-field"><span class="ui-field__label"><label for="fax">ファックス番号</label></span><div{!! $ng('fax') !!}><div class="op-form__ctl"><input type="text" name="fax" id="fax" class="inputM" value="{{ $v('fax') }}" />
		{!! $tip(0) !!}{!! $msg('fax') !!}
		</div></div></div>
		<div class="ui-field"><span class="ui-field__label"><label for="kyuyo_marume">給与丸め</label></span><div class="op-form__ctl"><select name="kyuyo_marume" id="kyuyo_marume" class="selectBox" />
		<option value="15"@if ((string) $v('kyuyo_marume') === '15') selected="selected"@endif>15</option>
		<option value="30"@if ((string) $v('kyuyo_marume') === '30') selected="selected"@endif>30</option>
		</select>分
		</div></div>
		<div class="ui-field"><span class="ui-field__label"><label for="start_work_time1">始業時間</label></span><div class="op-form__ctl"><select name="start_work_time1" id="start_work_time1" class="selectBox" />
		@for ($i = 0; $i <= 23; $i++)
			<option value="{{ $i }}"@if ((int) $hour === $i) selected="selected"@endif>{{ $i }}</option>
		@endfor
		</select>時
		<select name="start_work_time2" id="start_work_time2" class="selectBox" />
		@for ($i = 0; $i <= 6; $i++)
			<option value="{{ $i }}0"@if ((string) $v('start_work_time2') === $i . '0') selected="selected"@endif>{{ $i }}0</option>
		@endfor
		</select>分
		</div></div>
		<div class="ui-field"><span class="ui-field__label"><label for="break_time">休憩時間</label></span><div class="op-form__ctl"><select name="break_time" id="break_time" class="selectBox" />
		@for ($i = 0; $i <= 18; $i++)
			<option value="{{ $i }}0"@if ((string) $v('break_time') === $i . '0') selected="selected"@endif>{{ $i }}0</option>
		@endfor
		</select>分
		</div></div>
</div>
</div></section>

@unless ($setup)
<section class="ui-card mb-5"><header class="ui-card__head"><div><h2 class="ui-card__title">ホームページ情報</h2></div></header><div class="ui-card__body">
<div class="ui-grid op-form">
		<div class="ui-field"><span class="ui-field__label"><label for="hp_hyouji_name">ホームページ表示名称</label></span><div class="op-form__ctl"><input type="text" name="hp_hyouji_name" id="hp_hyouji_name" class="writeArea" value="{{ $v('hp_hyouji_name') }}" /></div></div>
		<div class="ui-field"><span class="ui-field__label"><label for="hp_hyouji_tel">ホームページ表示電話番号</label></span><div class="op-form__ctl"><input type="text" name="hp_hyouji_tel" id="hp_hyouji_tel" class="writeArea" value="{{ $v('hp_hyouji_tel') }}" style="ime-mode: disabled;" /></div></div>
		<div class="ui-field"><span class="ui-field__label"><label for="shop_url">店舗ホームページアドレス</label></span><div{!! $ng('shop_url') !!}><div class="op-form__ctl"><input type="text" name="shop_url" id="shop_url" class="writeArea" value="{{ $v('shop_url') }}" style="ime-mode: disabled;" />{!! $msg('shop_url') !!}</div></div></div>
		<div class="ui-field"><span class="ui-field__label"><label for="email">お問い合わせメールアドレス<em>※</em></label></span><div{!! $ng('email') !!}><div class="op-form__ctl"><input type="text" name="email" id="email" class="inputL" value="{{ $v('email') }}" />{!! $msg('email') !!}</div></div></div>
</div>
</div></section>
@else
<input type="hidden" name="shop_url" value="{{ $v('shop_url') }}" />
<input type="hidden" name="email" value="{{ $v('email') ?: $v('tantou_email') }}" />
@endunless

<section class="ui-card mb-5"><header class="ui-card__head"><div><h2 class="ui-card__title">管理者情報</h2></div></header><div class="ui-card__body">
<div class="ui-grid op-form">
		<div class="ui-field"><span class="ui-field__label"><label for="tantou">担当者<em>※</em></label></span><div{!! $ng('tantou') !!}><div class="op-form__ctl"><input type="text" name="tantou" id="tantou" class="inputL" value="{{ $v('tantou') }}" />
		{!! $tip(3) !!}{!! $msg('tantou') !!}
		</div></div></div>
		<div class="ui-field"><span class="ui-field__label"><label for="tantou_tel">担当者 電話番号</label></span><div{!! $ng('tantou_tel') !!}><div class="op-form__ctl"><input type="text" name="tantou_tel" id="tantou_tel" class="inputM" value="{{ $v('tantou_tel') }}" />
		{!! $tip(0) !!}{!! $msg('tantou_tel') !!}
		</div></div></div>
		<div class="ui-field"><span class="ui-field__label"><label for="tantou_fax">担当者 ファックス番号</label></span><div{!! $ng('tantou_fax') !!}><div class="op-form__ctl"><input type="text" name="tantou_fax" id="tantou_fax" class="inputM" value="{{ $v('tantou_fax') }}" />
		{!! $tip(0) !!}{!! $msg('tantou_fax') !!}
		</div></div></div>
		<div class="ui-field"><span class="ui-field__label"><label for="tantou_email">担当者 メールアドレス<em>※</em></label></span><div{!! $ng('tantou_email') !!}><div class="op-form__ctl"><input type="text" name="tantou_email" id="tantou_email" class="inputL" value="{{ $v('tantou_email') }}" />{!! $msg('tantou_email') !!}</div></div></div>
		<div class="ui-field"><span class="ui-field__label">ID</span><div class="op-form__ctl">master</div></div>
		<div class="ui-field"><span class="ui-field__label"><label for="pass">パスワード<em>※</em></label></span><div{!! $ng('pass') !!}><div class="op-form__ctl"><input type="text" name="pass" id="pass" class="inputM" value="{{ $v('pass') }}" />
		{!! $tip(100) !!}{!! $msg('pass') !!}
	</div></div></div>
</div>
</div></section>

<div class="btnBox flex justify-end">
<input type="submit" name="enter" id="enter" class="btn ui-btn ui-btn--primary" value="この内容で確認する" />
</div>

</form>

@endsection
