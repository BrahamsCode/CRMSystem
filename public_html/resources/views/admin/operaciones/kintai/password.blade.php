{{-- Legacy: system/category5/kintai/password_update.php (端末パスワード変更). UI moderna (x-ui.*, 2026-12-01): mismos campos y mensajes.
     Variables: $shopCd, $shops, $error, $passBefore, $passAfter --}}
@extends('layouts.legacy')

@section('menu', 'operaciones')

@section('title', '端末パスワード変更 - '.($siteName ?? '').' - ')

@section('body_class', 'passwordUpdate')

@section('content')
<x-ui.page-header title="端末パスワード変更" description="端末の設定画面にはいるためのパスワードの変更ができます。" />

<form class="form" method="post" action="{{ route('admin.operaciones.kintai.password.update') }}">
@csrf

@if ($error !== '')
<x-ui.alert variant="danger" class="mb-5"><p class="errorText">{{ $error }}</p></x-ui.alert>
@endif

<x-ui.card class="configArea max-w-2xl">
<div id="passwordTbl">
<x-ui.field label="店舗選択" for="shop">
<select name="shop" id="shop" class="ui-select">
@include('admin.operaciones.partials.options', ['placeholder' => '▼店舗選択', 'options' => $shops, 'selected' => $shopCd])
</select>
</x-ui.field>
<x-ui.input name="passBefore" id="passBefore" label="現在のパスワード" maxlength="30" :value="$passBefore" autocomplete="off" />
<x-ui.input name="passAfter" id="passAfter" label="新しいパスワード" maxlength="30" :value="$passAfter" autocomplete="off" class="mb-0" />
<!--■■ /#passwordTbl ■■--></div>
<x-slot:footer>
<input type="submit" name="act" id="act" class="ui-btn ui-btn--primary" value="　　変更　　" />
</x-slot:footer>
</x-ui.card>

</form>
@endsection
