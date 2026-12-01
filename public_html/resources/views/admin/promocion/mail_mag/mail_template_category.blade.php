{{-- テンプレートカテゴリ管理 (popup) — legacy: system/category3/mail_mag/mail_template_category.php
	UI moderna (paso 1): x-ui.card/input/button; mismos form1 (submitChk), .tableDisp (AJAX) y statusControl / rHref. --}}
@extends('layouts.legacy-popup')

@section('title', 'テンプレートカテゴリ管理' . ' - ' . $siteName)

@section('css')
{{-- UI moderna: sin las hojas import.css ni popInline.css del legacy --}}
@include('admin.promocion.inc._estilos_rank')
@endsection

@section('js')
<script type="text/javascript" src="{{ asset('legacy/system/js/scrollsmoothly.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/js/default.js') }}"></script>
<script type="text/javascript">

function submitChk(){

	if(!$("#name").val()){
		alert("入力がありません。");
		return false;
	}

	var flg = confirm ( "この内容で登録してもよろしいですか？\n\n書き直す場合は['キャンセル']ボタンを押して下さい");
	return flg;
}

function statusControl(type, target_cd, vl){

	if(type=="hyouji"){
		var ret = confirm("表示フラグを変更しますか？");
		if(ret == false){
			type = "";
		}
	}

	if(type=="del"){
		var ret = confirm("本当に削除してよろしいですか？");
		if(ret == false){
			type = "";
		}
	}

	$(".tableDisp").load("{{ route('legacy.promocion.mail_mag.ajax_mail_template_category') }}",{
		send_type:type,
		send_targetCd:target_cd,
		send_vl:vl
	});

}

function rHref(val){
	location.href = "{{ route('admin.promocion.template-categories.index') }}?cd="+val;
}

$(document).ready(function(){
	statusControl("");
});
</script>
@endsection

@section('content')
<x-ui.card title="テンプレートカテゴリ管理" class="mb-0">

<x-ui.section :title="$category ? '編集' : '新規登録'" :level="3">
<form action="{{ route('legacy.promocion.mail_mag.mail_template_category_register') }}" method="post" name="form1" id="form1" class="form flex flex-wrap items-end gap-3" onsubmit="return submitChk()">
@csrf
<x-ui.field label="名称" for="name" class="mb-0 min-w-[200px] flex-1"><input type="text" name="name" id="name" class="inputL ui-input" value="{{ $category?->name }}" /></x-ui.field>
<x-ui.button variant="primary" type="submit" value="登録" icon="check">登録</x-ui.button>
@if ($category)
<input type="hidden" name="cd" value="{{ $category->cd }}" />
@endif
</form>
</x-ui.section>

<div class="tableDisp mt-6"></div>

</x-ui.card>
@endsection
