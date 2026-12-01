{{--
	部品 / 項目 詳細 — legacy: category3/anketo(2)/anketo_form_detail.php (+ inc/anketo_function.php addStylePrint)
	Variables: $family, $title, $form, $data (formData: eachform<i>), $registerType, $kensu, $page
	UI moderna (paso 1): x-ui.card/button; el 戻る de imagen pasa a botón con el mismo name/id/value.
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', $title . ($registerType === 'new' ? ' 新規登録' : ' 修正') . ' - ' . $siteName)

@php
	$options = in_array($form->form_type, \App\Services\Promotions\AnketoItemService::OPTION_TYPES, true);
@endphp

@section('css')
@include('admin.promocion.inc._estilos_form')
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$("{{ $family->ac() }}").accordion('option', 'active', 0);
});
</script>
@endsection

@section('content')
<x-ui.card :title="$title . ' 詳細'">

<div class="form">

<fieldset>
<legend>{{ $title }}</legend>

<table class="tableBox fm-table">

	<tr>
		<th><label for="name">項目タイトル</label></th>
		<td>{{ $form->name }}</td>
	</tr>

	<tr>
		<th><label for="unit">単位</label></th>
		<td>{{ $form->unit }}</td>
	</tr>

	<tr>
		<th><label for="comment">コメント</label></th>
		<td>{!! nl2br(e($form->comment)) !!}</td>
	</tr>

	<tr>
		<th><label for="form_type">項目タイプ</label></th>
		<td>{{ $form->form_type }}

<span id="optionDisp">@if ($options)
オプション数:{{ $form->flds_row }}
@endif</span>

	</td>
	</tr>

	<tr>
		<th>項目設定</th>
		<td>
<div id="eachformData">
@if ($options)
@for ($i = 0; $i < (int) $form->flds_row; $i++)
表示値：{{ $data['eachform'.$i] ?? '' }}&nbsp;&nbsp;
<br/>
@endfor
@endif
</div>

		</td>
	</tr>

	<tr>
		<th><label for="style_class">表示仕様</label></th>
		<td>{{ \App\Services\Customers\CustomFieldService::STYLE_CLASSES[(string) $form->style_class] ?? '' }}</td>
	</tr>

</table>
</fieldset>

<div class="fm-actions">
<form method="get" name="reserve_list" id="reserve_list" class="form mr-auto" action="{{ $family->route('forms.index') }}">
<x-ui.button type="submit" name="reserve_list_btn" id="reserve_list_btn" value="戻る" icon="chevron-left">一覧へ戻る</x-ui.button>
<input type="hidden" name="pcd" id="pcd" value="{{ $form->tb_c3_anketo_cate_cd }}" />
<input type="hidden" name="kensu" id="kensu" value="{{ $kensu }}" />
<input type="hidden" name="page" id="page" value="{{ $page }}" />
</form>

<form method="post" name="form1" id="form1" class="form" action="{{ $family->route('forms.edit') }}">
<input type="hidden" name="cd" id="cd" value="{{ $form->cd }}" />
<input type="hidden" name="pcd" id="pcd" value="{{ $form->tb_c3_anketo_cate_cd }}" />
<x-ui.button variant="primary" type="submit" name="enter" id="enter" value="修正する" icon="pencil">修正する</x-ui.button>
</form>
</div>


<!-- / .form --></div>
</x-ui.card>
@endsection
