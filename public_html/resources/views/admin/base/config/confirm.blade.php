{{-- 基本情報確認・変更 / 基本情報登録 の確認: config_confirm.php sin errores
     UI moderna (x-ui.*, 2026-12-01; S5 en préstamo): cada fieldset es una tarjeta con .op-dl; mismos formularios ocultos y botones. --}}
@php
    $v = fn ($f) => $data[$f] ?? '';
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
});
</script>
@endsection

@section('content')
<x-ui.page-header :title="$setup ? '基本情報登録' : '基本情報確認・変更'" />

<div class="form">

<section class="ui-card mb-5"><header class="ui-card__head"><div><h2 class="ui-card__title">会社情報</h2></div></header><div class="ui-card__body">
<dl class="op-dl">
		<div><dt>会社名/屋号(カナ)</dt><dd><small>{{ $v('kaishamei_kana') }}</small></dd></div>
		<div><dt>会社名/屋号</dt><dd>{{ $v('kaishamei') }}</dd></div>
		<div><dt>代表者名(カナ)</dt><dd><small>{{ $v('daihyoushamei_kana') }}</small></dd></div>
		<div><dt>代表者名</dt><dd>{{ $v('daihyoushamei') }}</dd></div>
		<div><dt>登記年月日</dt><dd>{{ $v('toukibi') }}</dd></div>
		<div><dt>業種</dt><dd>{{ $v('gyoushu') }}</dd></div>
		<div><dt>郵便番号</dt><dd>{{ $v('zip') }}</dd></div>
		<div><dt>都道府県</dt><dd>{{ $v('pref') }}</dd></div>
		<div><dt>市区町村(カナ)</dt><dd><small>{{ $v('add_kana') }}</small></dd></div>
		<div><dt>市区町村</dt><dd>{{ $v('add') }}</dd></div>
		<div><dt>丁目・番地</dt><dd>{{ $v('add_number') }}</dd></div>
		<div><dt>マンション・ビル名(カナ)</dt><dd><small>{{ $v('add_build_kana') }}</small></dd></div>
		<div><dt>マンション・ビル名</dt><dd>{{ $v('add_build') }}</dd></div>
		<div><dt>電話番号</dt><dd>{{ $v('tel') }}</dd></div>
		<div><dt>ファックス番号</dt><dd>{{ $v('fax') }}</dd></div>
	  	<div><dt>給与丸め</dt><dd>{{ $v('kyuyo_marume') }}分</dd></div>
		<div><dt>始業時間</dt><dd>{{ $v('start_work_time1') }}時&nbsp;{{ $v('start_work_time2') }}分</dd></div>
  	<div><dt>休憩時間</dt><dd>{{ $v('break_time') }}分</dd></div>

</dl>
</div></section>

@unless ($setup)
<section class="ui-card mb-5"><header class="ui-card__head"><div><h2 class="ui-card__title">ホームページ情報</h2></div></header><div class="ui-card__body">
<dl class="op-dl">
		<div><dt>ホームページ表示名称</dt><dd>{{ $v('hp_hyouji_name') }}</dd></div>
		<div><dt>ホームページ表示電話番号</dt><dd>{{ $v('hp_hyouji_tel') }}</dd></div>
		<div><dt>店舗ホームページアドレス</dt><dd>{{ $v('shop_url') }}</dd></div>
		<div><dt>店舗メールアドレス</dt><dd>{{ $v('email') }}</dd></div>

</dl>
</div></section>
@endunless

<section class="ui-card mb-5"><header class="ui-card__head"><div><h2 class="ui-card__title">管理者情報</h2></div></header><div class="ui-card__body">
<dl class="op-dl">
		<div><dt>担当者</dt><dd>{{ $v('tantou') }}</dd></div>
		<div><dt>担当者 電話番号</dt><dd>{{ $v('tantou_tel') }}</dd></div>
		<div><dt>担当者 ファックス番号</dt><dd>{{ $v('tantou_fax') }}</dd></div>
		<div><dt>担当者 メールアドレス</dt><dd>{{ $v('tantou_email') }}</dd></div>
		<div><dt>ID</dt><dd>master</dd></div>
		<div><dt>パスワード</dt><dd>{{ $v('pass') }}</dd></div>

</dl>
</div></section>

<div class="btnBox flex flex-wrap justify-end gap-2">
<form method="post" action="config.php">
@foreach ($data as $key => $val)
<input type="hidden" name="{{ $key }}" value="{{ $val }}">
@endforeach
<input type="submit" name="modoru" value="書き直す" class="existBtn ui-btn" />
</form>
<form method="post" action="config_register.php">
@foreach ($data as $key => $val)
<input type="hidden" name="{{ $key }}" value="{{ $val }}">
@endforeach
<input type="hidden" name="act" value="up" />
<input type="submit" name="enter" value="この内容で登録する" class="existBtn ui-btn ui-btn--primary" />
</form>
</div>

</div>

@endsection
