{{-- エリア 新規登録 / 情報更新: system/category0/config/area_edit.php
     UI moderna (x-ui.*, 2026-12-01; S5 en préstamo): árbol dTree en tarjeta a la izquierda (arriba en móvil) y el
     contenido en otra; mismos formularios, nombres, URL del legacy (area*.php) y textos. --}}
@php $whichone = $upflg === 'update' ? '情報更新' : '新規登録'; @endphp
@extends('layouts.legacy')

@section('title', 'エリア' . $whichone . ' - ' . $siteName)

@section('menu', 'base')

@section('css')
<link href="/system/category0/config/css/fukidashi.css" rel="stylesheet" type="text/css" media="all" />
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
<x-ui.page-header :title="'エリア' . $whichone" />

<div class="op-area m-0">
		@include('admin.base.areas._tree', ['treeUrl' => 'area_edit.php', 'treeAreaCd' => $data['area_cd'] ?? ''])
		<div class="btnBox m-0 min-w-0">
				<!-- フォーム -->
				<form action="area_edit.php" method="post" enctype="multipart/form-data">
				<x-ui.card>
					<div class="ui-grid op-form">
						<div class="ui-field op-form__wide">
							<label class="ui-field__label" for="area_name">エリア名</label>
							<div class="op-form__ctl">
								<input name="name" id="area_name" class="ui-input" style="ime-mode: active;" type="text" value="{{ $data['name'] ?? '' }}" />
								{!! $error !!}
							</div>
						</div>
						<div class="ui-field op-form__wide">
							<label class="ui-field__label" for="area_comment">備考</label>
							<div class="op-form__ctl">
								<textarea name="comment" id="area_comment" class="ui-textarea" rows="3" style="ime-mode: active;">{{ $data['comment'] ?? '' }}</textarea>
							</div>
						</div>
					</div>
					@if ($pidChanged)
					<x-ui.alert variant="warning" class="mt-4"><p class="m0">※親エリアが変更されます。よろしければ「確認画面へ」をクリックして下さい。</p></x-ui.alert>
					@endif
					<input type="hidden" name="pid" value="{{ request('pid') }}" />
					<input type="hidden" name="area_cd" value="{{ $data['area_cd'] ?? '' }}" />
					<input type="hidden" name="upflg" value="{{ $upflg }}" />
					<x-slot:footer>
					<input type="button" value="一覧へ"  class="existBtn ui-btn" onclick="document.ichiran_form.submit()"/>
					<input type="submit" value="確認画面へ"  class="existBtn ui-btn ui-btn--primary" />
					</x-slot:footer>
				</x-ui.card>
				</form>
				<form name="ichiran_form" action="area.php" method="post" enctype="multipart/form-data">
					<input type="hidden" name="pid" value="{{ request('pid') }}" />
					<input type="hidden" name="page" value="{{ request('page') }}" />
				</form>
		</div>
</div>
@endsection
