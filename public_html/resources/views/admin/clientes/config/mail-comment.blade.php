{{-- Legacy: system/category1/config/mail_comment.php (メールコメント; sin enlace en el menú). El registro
     (mail_comment_register.php) es admin.clientes.mail-comment.update. UI moderna (préstamo S1, P3).
     Variables: $siteName, $entryComment / $exitComment (nyushitsu_komento / taishitsu_komento de tb_felica_mode cd = 2,
       guardados con get_form2(): se imprimen sin volver a escapar) --}}
@extends('layouts.legacy')

@section('menu', 'clientes')
@section('title', 'メールコメント管理 - ' . $siteName)

@section('js')
<script type="text/javascript">
$(document).ready(function() {

	$(".ac3").accordion('option', 'active', 0);

});

</script>

<script type="text/javascript">

function submitChk () {
	if(document.form1.nyushitsu_komento.value == ""){
		alert("入室コメントが空白です。\n\n入室コメントをご記入下さい。");
		return false;
	}

	if(document.form1.taishitsu_komento.value == ""){
		alert("退室コメントが空白です。\n\n退室コメントをご記入下さい。");
		return false;
	}

	var flg = confirm ( "この内容で登録してもよろしいですか？\n\n書き直す場合は[キャンセル]ボタンを押して下さい");
	return flg;

}

</script>
@endsection

@section('content')
<form method="post" name="form1" id="form1" action="{{ route('admin.clientes.mail-comment.update') }}" onsubmit="return submitChk()">
@csrf
<x-ui.card title="メールコメント登録" description="メールコメント情報">
<x-ui.alert variant="info">※{生徒名}と入力された箇所には生徒の名前が挿入されます。<br />
※{時間}と入力された箇所には時間が挿入されます。</x-ui.alert>

<div class="ui-grid">
<x-ui.field label="入室コメント" for="nyushitsu_komento">
<textarea name="nyushitsu_komento" id="nyushitsu_komento" class="ui-textarea" maxlength="200" rows="3">{!! $entryComment !!}</textarea>
</x-ui.field>
<x-ui.field label="退室コメント" for="taishitsu_komento">
<textarea name="taishitsu_komento" id="taishitsu_komento" class="ui-textarea" maxlength="200" rows="3">{!! $exitComment !!}</textarea>
</x-ui.field>
</div>

<x-slot:footer>
<input type="hidden" name="act" id="act" value="new" />
<x-ui.button variant="primary" type="submit" name="enter" id="reivse" value="この内容で登録する" icon="check">この内容で登録する</x-ui.button>
</x-slot:footer>
</x-ui.card>
</form>
@endsection
