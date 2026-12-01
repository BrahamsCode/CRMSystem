{{-- エリア 確認 (alta / edición / borrado): system/category0/config/area_confirm.php
     UI moderna (x-ui.*, 2026-12-01; S5 en préstamo): árbol dTree en tarjeta a la izquierda (arriba en móvil) y el
     contenido en otra; mismos formularios, nombres, URL del legacy (area*.php) y textos. --}}
@php
    $btn = ['new' => '登録', 'update' => '更新', 'del' => '削除'][$mode];
    $whichone = ['new' => '新規登録', 'update' => '情報更新', 'del' => '情報削除'][$mode];
@endphp
@extends('layouts.legacy')

@section('title', 'エリア' . $whichone . ' - ' . $siteName)

@section('menu', 'base')

@section('css')
<link rel="stylesheet" href="/system/category0/config/css/dtree.css" type="text/css" />
@endsection

@section('js')
<script type="text/javascript" src="/system/category0/config/js/dtree.js"></script>
<script type="text/javascript">
$(document).ready(function() {
	$(".ac1").accordion('option', 'active', 0);
});
</script>
@endsection

@section('content')
<x-ui.page-header :title="'エリア' . $whichone . ' 確認'" />

<div class="op-area m-0">
		@include('admin.base.areas._tree', ['treeUrl' => null])
		<x-ui.card class="min-w-0">
			<dl class="op-dl">
				<div class="is-wide"><dt>エリア名</dt><dd class="text-base font-bold">{{ $data['name'] ?? '' }}</dd></div>
				<div class="is-wide"><dt>備考</dt><dd>{!! nl2br(e($data['comment'] ?? '')) !!}</dd></div>
			</dl>
			<x-slot:footer>
		<div class="btnBox flex flex-wrap justify-end gap-2">
			@if ($mode !== 'del')
			<form method="post" action="area_edit.php">
				<input type="submit" name="modoru" value="書き直す" class="existBtn ui-btn" />
				@foreach ($data as $key => $val)<input type="hidden" name="{{ $key }}" value="{{ $val }}">@endforeach
				<input type="hidden" name="upflg" value="">
			</form>
			<form method="post" action="area_register.php">
				<input type="submit" name="act" value="この内容で{{ $btn }}する" class="existBtn ui-btn ui-btn--primary" />
				@foreach ($data as $key => $val)<input type="hidden" name="{{ $key }}" value="{{ $val }}">@endforeach
				<input type="hidden" name="upflg" value="{{ $mode }}">
			</form>
			@else
			<form method="post" action="area.php">
				<input type="hidden" name="pid" value="{{ request('pid') }}">
				<input type="submit" name="modoru" value="一覧へ戻る" class="existBtn ui-btn" />
			</form>
			<form method="post" action="area_register.php">
				<input type="submit" name="act" value="削除する" class="existBtn ui-btn ui-btn--danger" />
				@foreach ($data as $key => $val)<input type="hidden" name="{{ $key }}" value="{{ $val }}">@endforeach
				<input type="hidden" name="upflg" value="del">
				<input type="hidden" name="del_cd" value="{{ $data['cd'] ?? '' }}">
			</form>
			@endif
		</div>
			</x-slot:footer>
		</x-ui.card>
</div>
@endsection
