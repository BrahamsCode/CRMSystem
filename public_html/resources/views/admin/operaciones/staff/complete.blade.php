{{-- Legacy: system/category5/staff/staff_entry_complete.php (スタッフ登録情報 tras registrar).
     Variables: $data (tb_staff des-escapado), $staff, $isAdminAccount, $imageUrl, $shopNames, $groupNames, $hasHomepage
     UI moderna (2026-12-01): cabecera x-ui.page-header con los botones, ficha en tarjetas (partials/summary). --}}
@extends('layouts.legacy')

@section('menu', 'operaciones')

@section('title', 'スタッフ登録情報 - '.($siteName ?? ''))

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac1").accordion('option', 'active', 0);
});
</script>
@endsection

@section('content')
@php($buttons = '<a href="'.e(route('admin.operaciones.staff.create')).'" class="ui-btn ui-btn--primary">続けて新規登録する</a>'."\n"
    .'<a href="'.e(route('admin.operaciones.staff.index', ['act' => 'return'])).'" class="ui-btn">スタッフ一覧から検索する</a>')
<x-ui.page-header title="スタッフ登録情報">
<x-slot:actions>
{!! $buttons !!}
</x-slot:actions>
</x-ui.page-header>

<div class="form">
@include('admin.operaciones.staff.partials.summary')

<div class="btnBox flex flex-wrap justify-end gap-2">
{!! $buttons !!}
</div>

<!-- / .form --></div>
@endsection
