{{-- Legacy: system/category5/kintai/password_update_complete.php. UI moderna (x-ui.*, 2026-12-01). Variables: $shopCd --}}
@extends('layouts.legacy')

@section('menu', 'operaciones')

@section('title', '端末パスワード変更 - '.($siteName ?? '').' - ')

@section('body_class', 'passwordUpdate')

@section('content')
<x-ui.page-header title="端末パスワード変更" />

<x-ui.card class="max-w-2xl">
<x-ui.alert variant="success" class="mb-0"><p>端末パスワード変更しました。</p></x-ui.alert>
<x-slot:footer>
<form class="form" method="get" action="{{ route('admin.operaciones.kintai.password.edit') }}">
<div class="btnBox">
<input type="submit" class="ui-btn" value="　　戻る　　" />
<input type="hidden" name="shop" value="{{ $shopCd }}" />
<!-- □□ /.btnBox □□ --></div>
</form>
</x-slot:footer>
</x-ui.card>
@endsection
