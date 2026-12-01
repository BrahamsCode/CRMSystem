{{--
	Plantilla de aviso de puntos (popup) — legacy: category3/point/point_{alert,shikkou,shikkou_alert}_mail_template_entry.php
	Variables: $type, $heading, $title, $body, $cd (solo shikkou_alert), $close (función del padre), $completed,
	  $surnameEnabled, $pointEnabled, $visitsEnabled
	UI moderna (paso 1): x-ui.card/field/alert/button; etiquetas de reemplazo con .env-tag (inc/_estilos_envio); mismos #form
	(submitChk), #title, #naiyou y #popCloseBtn.
--}}
@extends('layouts.legacy-popup')

@section('title', 'メールテンプレート' . ' - ' . $siteName)

@section('css')
@include('admin.promocion.inc._estilos_envio')
@endsection

@section('js')
<script type="text/javascript">
function submitChk(){
	var errorCheck = 0;
	var errorTxt = "";

	if($("#title").val() == ""){
		errorCheck = 1;
		errorTxt += "タイトル,";
	}
	if($("#naiyou").val() == ""){
		errorCheck = 1;
		errorTxt += "内容,";
	}
	if(errorCheck == 1){
		alert(errorTxt+"が入力されていません。");
		return false;
	}

	return confirm ( "この内容で登録してもよろしいですか？\n\n書き直す場合は['キャンセル']ボタンを押して下さい");
}

$(document).ready(function(){
	$("#popCloseBtn").click(function(){
		@if ($isTablet) roid.windowClose(); @else window.parent.{{ $close }}(""); @endif
	});
});
@if ($completed)
@if ($isTablet) roid.windowClose(); @else window.parent.{{ $close }}(""); @endif
@endif
</script>
@endsection

@php
	$readonly = ' type="text" readonly="readonly" class="env-tag" onclick="this.select(0,this.value.length)"';
	$tag = fn (string $t) => '<input value="{' . $t . '}"' . $readonly . ' aria-label="置換タグ" />';
@endphp

@section('content')
<x-ui.card :title="preg_replace('/^■/u', '', (string) $heading)" class="mb-0">

<form action="{{ route('admin.promocion.points.template.update', ['type' => $type]) }}" method="post" name="form1" id="form" class="form" onsubmit="return submitChk()">
@csrf
@if ($cd !== null)
<input type="hidden" name="cd" value="{{ $cd }}">
@endif
<div class="grid gap-4">
<x-ui.field label="タイトル" for="title" required class="mb-0"><input type="text" name="title" id="title" class="inputL ui-input" value="{{ $title }}" /></x-ui.field>

<div class="normalMailArea">
<x-ui.field label="内容" for="naiyou" required class="mb-0">
	<x-ui.alert variant="info" class="mb-3"><p class="m-0 leading-8">{!! $tag('名前') !!} と入力された箇所には顧客の<strong class="text-danger">名前</strong>が挿入されます。<br />
	@if ($surnameEnabled)
	{!! $tag('苗字') !!} と入力された箇所には顧客の<strong class="text-danger">苗字</strong>が挿入されます。<br />
	@endif
	{!! $tag('ID') !!} と入力された箇所には顧客の<strong class="text-danger">ID番号</strong>が挿入されます。<br />
	{!! $tag('誕生月日') !!} と入力された箇所には顧客の<strong class="text-danger">誕生月日</strong>が挿入されます。<br />
	{!! $tag('住所') !!} と入力された箇所には顧客の<strong class="text-danger">住所</strong>が挿入されます。<br />
	{!! $tag('電話番号') !!} と入力された箇所には顧客の<strong class="text-danger">電話番号</strong>が挿入されます。<br />
	@if ($pointEnabled)
	{!! $tag('ポイント数') !!} と入力された箇所には顧客の<strong class="text-danger">ポイント数</strong>が挿入されます。<br />
	@endif
	@if ($visitsEnabled)
	{!! $tag('最終来店日') !!} と入力された箇所には顧客の<strong class="text-danger">最終来店</strong>が挿入されます。<br />
来店履歴が無い場合はそのまま表示されてしまいますので、ご注意ください。<br />(フォローメール推奨)
	@endif
	</p></x-ui.alert>
<textarea name="naiyou" id="naiyou" class="mceNoEditor ui-textarea" cols="30" rows="16">{{ $body }}</textarea>
	<p class="mt-2 text-[13px] text-muted">※ 他ページで表示されている文章をコピー&amp;ペーストなどで張り付けた場合、改行などが行われないなどの挙動が発生する場合がありますのでご注意ください。</p>
</x-ui.field>
</div>
</div>

<div class="mt-5 flex flex-wrap justify-end gap-2 border-t border-line pt-4">
<x-ui.button id="popCloseBtn" value="　閉じる　">閉じる</x-ui.button>
<x-ui.button variant="primary" type="submit" value="この内容で登録する" icon="check">この内容で登録する</x-ui.button>
</div>
</form>
</x-ui.card>
@endsection
