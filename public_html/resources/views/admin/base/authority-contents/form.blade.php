{{-- 権限項目管理 (popup de alta/edición en iframe): system/category0/config/authority_contents.php
     UI moderna (x-ui.*, 2026-12-01; S5 en préstamo): sin import.css; tarjeta con campos ui-field, mismos
     nombres/ids (form1, type, name, tb_base_system_cd…), mismo submitChk por AJAX y textos. --}}
@extends('layouts.legacy-popup')

@section('title', '権限項目管理 - ' . $siteName)

@section('js')
<script type="text/javascript" src="/system/js/scrollsmoothly.js"></script>
<script type="text/javascript" src="/system/js/iepngfix.js"></script>
{{-- el legacy volvía a cargar jquery-1.3.2 aquí; ya lo carga el <head> y recargarlo quitaría el token CSRF de $.ajaxSetup --}}
<script type="text/javascript">

function submitChk () {
	if (document.form1.type.value == ""){

		alert("タイプを選択してください。");
		return false;

	} else if (document.form1.name.value == "") {

		alert("項目名を記入してください。");
		return false;

	} else if (document.form1.tb_base_system_cd.value == "") {

		alert("大カテゴリーを選択してください。");
		return false;

	} else {

		var flg = confirm ( "この内容で登録してもよろしいですか？\n\n書き直す場合は['キャンセル']ボタンを押して下さい");

		if (flg) {
			var sendData = $("#form1").serialize();
			$.ajax({
				type: "POST",
				url: "ajax_authority_contents_register.php",
				data: sendData,
				success: function(resp){
					alert (resp);
					parent.location.href = 'authority_contents_list.php';
				}
			});
		}

		return false;
	}
}

</script>
@endsection

@php
    $isEdit = $data !== null;
    $type = $isEdit && (int) $data->cd < 1000 ? '1' : '2';
@endphp

@section('content')
<form method="post" name="form1" id="form1" class="form" action="" onsubmit="return submitChk()">

<x-ui.card title="権限項目情報">
<fieldset class="m-0 border-0 p-0">
<legend class="sr-only">権限項目情報</legend>

<div class="ui-grid op-form">
<div class="ui-field">
<label class="ui-field__label" for="type">タイプ</label>
<div class="op-form__ctl">
@if ($isEdit)
	<p class="ui-static">{{ $type === '1' ? 'フォーム項目タイプ' : '機能タイプ' }}</p>
	<input type="hidden" name="type" id="type" value="{{ $type }}" />
@else
	<select name="type" id="type" class="ui-select">
		<option value="">▼タイプ選択</option>
		<option value="1">フォーム項目タイプ</option>
		<option value="2">機能タイプ</option>
	</select>
@endif
</div>
</div>

<div class="ui-field">
	<label class="ui-field__label" for="name">項目名</label>
	<div class="op-form__ctl"><input type="text" name="name" id="name" class="writeArea ui-input" value="{{ $data?->name }}" /></div>
</div>

<div class="ui-field">
<label class="ui-field__label" for="tb_base_system_cd">大カテゴリー</label>
<div class="op-form__ctl">
	<select name="tb_base_system_cd" id="tb_base_system_cd" class="ui-select">
	<option value="">▼大カテゴリー選択</option>
	@foreach ($baseSystems as $system)
	<option value="{{ $system->cd }}"@if ($isEdit && (string) $system->cd === (string) $data->tb_base_system_cd) selected="selected"@endif >{{ $system->system_name }}</option>
	@endforeach
	</select>
</div>
</div>

<div class="ui-field">
<span class="ui-field__label">表示</span>
<div class="op-form__ctl">
	<label class="ui-check" for="hyouji_flg"><input type="checkbox" name="hyouji_flg" id="hyouji_flg" value="1" {!! $data?->hyouji_flg === '1' ? ' checked="checked"' : '' !!} /><span>表示</span></label>
</div>
</div>

<div class="ui-field op-form__wide">
<label class="ui-field__label" for="comment">説明</label>
<div class="op-form__ctl">
	<textarea name="comment" id="comment" class="writeArea ui-textarea" rows="4">
{{ $data?->comment }}</textarea>
</div>
</div>
</div>

</fieldset>

<x-slot:footer>
<div class="btnBox">
@if ($isEdit)
<input type="submit" name="enter" id="revise" class="ui-btn ui-btn--primary" value="この内容で修正する" />
<input type="hidden" name="act" id="act" value="up" />
<input type="hidden" name="cd" id="cd" value="{{ $data->cd }}" />
@else
<input type="submit" name="enter" id="reivse" class="ui-btn ui-btn--primary" value="この内容で登録する" />
<input type="hidden" name="act" id="act" value="new" />
@endif
</div>
</x-slot:footer>
</x-ui.card>

</form>
@endsection
