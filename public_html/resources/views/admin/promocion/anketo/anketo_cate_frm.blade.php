{{--
	アンケート / お客様アンケート 新規登録・修正 — legacy: category3/anketo(2)/anketo_cate_frm.php
	Variables: $family, $mode, $action, $back, $data (get_form: texto plano, se imprime escapado), $errors (campo => HTML), $cd
	UI moderna (paso 1): x-ui.card/button; misma tabla del formulario (fm-table) y mismos campos y form1.
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', $family->title() . $mode . ' - ' . $siteName)

@php
	$v = fn (string $k) => $data[$k] ?? '';
	$bg = fn (string $k) => isset($errors[$k]) ? ' class="Ng"' : '';
	$err = fn (string $k) => $errors[$k] ?? '';
@endphp

@section('css')
@include('admin.promocion.inc._estilos_form')
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$("{{ $family->ac() }}").accordion('option', 'active', 0);
	window.scroll(0,0);
});
</script>
@endsection

@section('content')
<x-ui.card :title="$family->title() . $mode . ($family->isCustomer() ? '' : ' - ' . $siteName)">

<p class="mb-4 text-[13px]"><span class="attention">※</span>マークがある項目は、必須項目です。（空白にはしないで下さい）</p>

<form method="post" name="form1" id="form1" class="form" action="{{ $action }}">
<fieldset>
<legend>{{ $family->title() }}</legend>
<table class="tableBox fm-table">
	<tr>
		<th><label for="name">アンケート名<span class="attention">※</span></label></th>
		<td{!! $bg('name') !!}><input type="text" name="name" id="name" class="writeArea ui-input" value="{{ $v('name') }}" /><br />
		※アンケート名は、お客様回答時にアンケートフォーム上部へ表示されます。
		{!! $err('name') !!}
		</td>
	</tr>

	<tr>
		<th><label for="comment">管理用コメント</label></th>
		<td{!! $bg('comment') !!}><textarea name="comment" id="comment" class="writeArea ui-textarea" rows="3" onkeyup="resize_textarea(event)">{{ $v('comment') }}</textarea><br />
		※管理用コメントは、お客様には送信されません。
		{!! $err('comment') !!}
		</td>
	</tr>
@unless ($family->isCustomer())
	<tr>
		<th><label for="start_date">開始年月日<span class="attention">※</span></label></th>
		<td{!! $bg('start_date') !!}>
			<input type="text" name="start_date" id="start_date" maxlength="10" size="12" class="ui-input w-[9em]" value="{{ $v('start_date') }}" style="ime-mode:disabled;" />&nbsp; (例: 2009/12/01)
		{!! $err('start_date') !!}
		</td>
	</tr>
	<tr>
		<th><label for="end_date">終了年月日<span class="attention">※</span></label></th>
		<td{!! $bg('end_date') !!}>
			<input type="text" name="end_date" id="end_date" maxlength="10" size="12" class="ui-input w-[9em]" value="{{ $v('end_date') }}" style="ime-mode:disabled;" />&nbsp; (例: 2009/12/31)
		{!! $err('end_date') !!}
		</td>
	</tr>
@endunless
</table>
</fieldset>


<!--基本情報table start-->



<div class="fm-actions">
<x-ui.button :href="$back" icon="chevron-left" class="backBtnStyle mr-auto">{{ $family->isCustomer() ? 'アンケート一覧へ' : '一覧へ戻る' }}</x-ui.button>
<input type="hidden" name="cd" id="cd" value="{{ $cd }}" />
<input type="hidden" name="act" value="up">
<x-ui.button variant="primary" type="submit" name="enter" id="enter" :value="$family->isCustomer() ? '項目設定へ' : '登録する'" icon="check">{{ $family->isCustomer() ? '項目設定へ' : '登録する' }}</x-ui.button>
</div>

</form>
</x-ui.card>
@endsection
