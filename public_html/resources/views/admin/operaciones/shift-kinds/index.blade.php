{{-- Legacy: sección シフト区分管理 de system/category5/kintai/config.php (+ staff_shift_kind_register.php).
     Formulario de alta/edición (nombre y カラー con el ColorPicker del legacy) y lista con 修正・削除 y ▲▼.
     UI moderna (x-ui.*, 2026-12-01): alta/edición en tarjeta, lista en tabla con ▲▼; mismo ColorPicker (#color, #colorSelector),
     formularios (form1, form_<n>) y confirmaciones. El color de cada 区分 es un dato: va en style.
     Variables: $kind (StaffShiftKind|null en edición), $kinds (activos en orden), $siteName --}}
@extends('layouts.legacy')

@php($pageTitle = 'シフト区分管理')

@section('menu', 'operaciones')

@section('title', $pageTitle.' - '.($siteName ?? ''))

@section('css')
<link rel="stylesheet" media="screen" type="text/css" href="/system/category5/kintai/css/colorpicker.css" />
@endsection

@section('js')
<script src="/system/category5/kintai/js/colorpicker.js"></script>
<script type="text/javascript">
$(document).ready(function() {
	$(".ac3").accordion('option', 'active', 0);

	$('#color, #colorSelector').ColorPicker({
	onSubmit: function(hsb, hex, rgb, el) {
		$(el).val(hex);
		$(el).ColorPickerHide();
	},
	onBeforeShow: function () {
		$(this).ColorPickerSetColor(this.value);
	},
	onChange: function (hsb, hex, rgb) {
		$('#color').val('#' + hex);
		$('#colorSelector').css('backgroundColor', '#' + hex);
	}
})
});

function submitChk () {
	if(document.form1.name.value == ""){
		alert("{{ $pageTitle }}名が空白です。\n\n{{ $pageTitle }}名をご記入下さい。");
		return false;
	}
	var flg = confirm ( "この内容で登録してもよろしいですか？\n\n書き直す場合は['キャンセル']ボタンを押して下さい");
	return flg;
}

function submitChk2 (val) {
	element = eval("document.form_" + val);
	var flg = confirm ( "削除してもよろしいですか？\n\n削除しない場合は['キャンセル']ボタンを押して下さい");
	if(flg){
		element.submit();
	}
}
</script>
@endsection

@section('content')
<x-ui.page-header :title="$pageTitle" />

<form method="post" name="form1" id="form1" class="form" action="{{ $kind ? route('admin.operaciones.shift-kinds.update', $kind->cd) : route('admin.operaciones.shift-kinds.store') }}" onsubmit="return submitChk()">
@csrf
@if ($kind)
@method('PUT')
@endif
<x-ui.card :title="$pageTitle . ' 登録'" class="mb-5">
<div class="ui-grid op-form">
<div class="ui-field"><label class="ui-field__label" for="name">{{ $pageTitle }}名</label><div class="op-form__ctl">
<input type="text" name="name" id="name" class="writeArea ui-input" value="{{ old('name', $kind?->name) }}" />
</div></div>
<div class="ui-field"><label class="ui-field__label" for="color">{{ $pageTitle }}　カラー</label><div class="op-form__ctl flex-nowrap">
<input type="text" name="color" id="color" class="writeArea ui-input" value="{{ old('color', $kind?->color) }}" />
<div id="colorSelector" class="op-swatch op-swatch--lg" style="background-color: {{ old('color', $kind?->color) }};" role="button" tabindex="0" aria-label="カラー"></div>
</div></div>
</div>
<x-slot:footer>
<div class="btnBox">
@if ($kind)
<input type="submit" name="enter" id="revise" class="ui-btn ui-btn--primary" value="この内容で修正する" />
<input type="hidden" name="cd" id="cd" value="{{ $kind->cd }}" />
@else
<input type="submit" name="enter" id="reivse" class="ui-btn ui-btn--primary" value="この内容で登録する" />
@endif
</div>
</x-slot:footer>
</x-ui.card>
</form>

<x-ui.card :title="$pageTitle . '一覧'" :description="$kinds->isNotEmpty() ? $kinds->count() . '件の該当結果を表示しています。' : null" flush>
<div class="form">
@if ($kinds->isNotEmpty())
<div class="ui-table-wrap rounded-none border-0 shadow-none">
<table class="ui-table">
<thead>
	<tr>
		<th scope="col">{{ $pageTitle }}名</th>
		<th scope="col">カラー</th>
		<th scope="col">修正・削除</th>
		<th scope="col">並び</th>
	</tr>
</thead>
<tbody>
@foreach ($kinds as $row)
@php($memCnt = $loop->iteration)
	<tr>
	<td class="font-bold">{{ $row->name }}</td>
	<td>
@if (filled($row->color))
		<span class="op-swatch" style="background-color: {{ $row->color }};"></span>
@endif
	</td>
	<td class="whitespace-nowrap">
	<span class="inline-flex gap-2">
	<a href="{{ route('admin.operaciones.shift-kinds.index', ['cd' => $row->cd]) }}" class="ui-btn ui-btn--sm">修正</a>
	<a href="javascript:void(0)" onclick="submitChk2({{ $memCnt }}); return false;" class="ui-btn ui-btn--sm ui-btn--danger">削除</a>
	</span>
	<form method="post" name="form_{{ $memCnt }}" id="form_{{ $memCnt }}" class="displayNone" action="{{ route('admin.operaciones.shift-kinds.destroy', $row->cd) }}">
	@csrf
	@method('DELETE')
	<input type="hidden" name="cd" class="btn" value="{{ $row->cd }}">
	<input type="submit" name="delete" class="btn" value="削除する">
	</form>
	</td>
	<td class="whitespace-nowrap">
	<span class="op-sort">
	<span class="op-sort__n">{{ $loop->iteration }}</span>
@unless ($loop->first)
	<a href="{{ route('admin.operaciones.shift-kinds.sort', ['thisCd' => $row->cd, 'kind' => 'up']) }}" class="ui-btn ui-btn--sm ui-btn--ghost" aria-label="上へ">▲</a>
@endunless
@unless ($loop->last)
	<a href="{{ route('admin.operaciones.shift-kinds.sort', ['thisCd' => $row->cd, 'kind' => 'down']) }}" class="ui-btn ui-btn--sm ui-btn--ghost" aria-label="下へ">▼</a>
@endunless
	</span>
	</td>
  </tr>
@endforeach
</tbody>
</table>
</div>
@else
<x-ui.empty icon="inbox" :title="$pageTitle . 'は登録されていません。'" />
@endif
</div>
</x-ui.card>
@endsection
