{{-- 店舗登録情報 (完了): system/category0/shop/shop_new_complete.php
     UI moderna (x-ui.*, 2026-12-01; S5 en préstamo): ficha _display en tarjeta. --}}
@extends('layouts.legacy')

@section('title', '店舗登録情報 - ' . $siteName)

@section('menu', 'base')

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac2").accordion('option', 'active', 0);
});
</script>
@endsection

@section('content')
<x-ui.page-header title="店舗登録情報" description="登録情報は以下の通りです。" />

<div class="form">

@include('admin.base.shops._display', ['variant' => 'complete'])

</div>
@endsection
