{{--
	アンケート詳細 — legacy: category3/anketo(2)/anketo_cate_detail.php (sin enlaces en el legacy; se conserva)
	Variables: $family, $cate, $kensu, $page
	UI moderna (paso 1): x-ui.card/button; el 戻る de imagen (btn_back_list_off.gif) pasa a botón con el mismo name/id/value.
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', $family->title() . ' 修正 - ' . $siteName)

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
<x-ui.card :title="$family->title() . ' 詳細'">

<div class="form">

<fieldset>
<legend>{{ $family->title() }}</legend>

<table class="tableBox fm-table">

	<tr>
		<th><label for="name">アンケート名</label></th>
		<td>{{ $cate->name }}</td>
	</tr>

	<tr>
		<th><label for="comment">コメント</label></th>
		<td>{{ $cate->comment }}</td>
	</tr>

	<tr>
		<th><label for="start_date">開始年月日</label></th>
		<td>{{ \App\Services\Promotions\AnketoSurveyService::date($cate->start_date) ?: '指定なし' }}</td>
	</tr>

	<tr>
		<th><label for="end_date">終了年月日</label></th>
		<td>{{ \App\Services\Promotions\AnketoSurveyService::date($cate->end_date) ?: '指定なし' }}</td>
	</tr>

</table>
</fieldset>

<div class="fm-actions">
<form method="post" name="reserve_list" id="reserve_list" class="form mr-auto" action="{{ $family->route('index') }}">
<x-ui.button type="submit" name="reserve_list_btn" id="reserve_list_btn" value="戻る" icon="chevron-left">一覧へ戻る</x-ui.button>
<input type="hidden" name="kensu" id="kensu" value="{{ $kensu }}" />
<input type="hidden" name="page" id="page" value="{{ $page }}" />
</form>

<form method="post" name="form1" id="form1" class="form" action="{{ $family->route('edit') }}">
<input type="hidden" name="cd" id="cd" value="{{ $cate->cd }}" />
<x-ui.button variant="primary" type="submit" name="enter" id="enter" value="修正する" icon="pencil">修正する</x-ui.button>
</form>
</div>


<!-- / .form --></div>
</x-ui.card>
@endsection
