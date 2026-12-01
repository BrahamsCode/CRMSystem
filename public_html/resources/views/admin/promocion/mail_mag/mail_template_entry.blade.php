{{-- テンプレート登録 (popup) — legacy: system/category3/mail_mag/mail_template_entry.php
	UI moderna (paso 1): x-ui.card/field/radio/button; sin import.css. Se conservan form1 (#form), #tb_mail_template_category_cd, #title,
	#naiyou, #naiyou_deco, .selectMailType, .normalMailArea, .decoMailArea y #popCloseBtn (popUpWinClose del padre).
--}}
@extends('layouts.legacy-popup')

@section('title', 'テンプレートカテゴリ管理' . ' - ' . $siteName)

@section('css')
@include('admin.promocion.inc._estilos_envio')
@endsection

@section('js')
<script type="text/javascript" src="{{ asset('legacy/system/js/scrollsmoothly.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/js/default.js') }}"></script>

<!-- TinyMCE -->
<script type="text/javascript" src="{{ asset('legacy/system/category3/decomail/js/tiny_mce/tiny_mce.js') }}"></script>
<script type="text/javascript">
	tinyMCE.init({
		mode : "textareas",
		theme : "advanced",
		editor_deselector : "mceNoEditor",
		plugins : "inlinepopups,paste,emojidocomo,emojiau,emojisoftbank",
		theme_advanced_buttons1 : "forecolor,separator,justifyleft,justifycenter,justifyright,separator,link,unlink",
		theme_advanced_buttons2 : "emojidocomo,emojiau,emojisoftbank,emotions",
		theme_advanced_buttons3 : "",
		theme_advanced_toolbar_location : "top",
		theme_advanced_toolbar_align : "left",

		//spanをfont、divに変換
		convert_fonts_to_spans : false,
		formats : {
			forecolor : {inline : 'font',attributes : {color : '%value'}}, //フォントカラー
			fontsize : {inline : 'font',attributes : {size : '%value'}} //フォントサイズ
		},

		external_image_list_url : "js/image_list.js",
		extended_valid_elements : "td[*],div[*]",
		language:"ja",
		height : '400px'
	});
</script>
<!-- /TinyMCE -->

<script type="text/javascript">

function submitChk(){
	var errorCheck = 0;
	var errorTxt = "";

	if($("#tb_mail_template_category_cd").val() == ""){
		errorCheck = 1;
		errorTxt += "カテゴリ,";
	}

	if($("#title").val() == ""){
		errorCheck = 1;
		errorTxt += "タイトル,";
	}

	if($(".selectMailType:checked").length < 1){
		errorCheck = 1;
		errorTxt += "タイプ,";
	}

	if($(".selectMailType:checked").val() == "" && $("#naiyou").val() == ""){
		errorCheck = 1;
		errorTxt += "内容,";
	}

	if(errorCheck == 1){
		alert(errorTxt+"が入力されていません。");
		return false;
	}


	var flg = confirm ( "この内容で登録してもよろしいですか？\n\n書き直す場合は['キャンセル']ボタンを押して下さい");
	return flg;
}


function selectMailTypeFunc(){
	$(".selectMailType").change(function(){
		selectMailTypeFuncCore();
	});
}

function selectMailTypeFuncCore(){
	var target = $("input:radio:checked");
	if(target.length > 0){
		if(target.val() == "deco"){
			$(".decoMailArea").css("display", "");
			$(".normalMailArea").css("display", "none");
		}

		if(target.val() == ""){
			$(".decoMailArea").css("display", "none");
			$(".normalMailArea").css("display", "");
		}
	}
}


$(document).ready(function(){
	selectMailTypeFunc();
	selectMailTypeFuncCore();


	$("#popCloseBtn").click(function(){
		@if ($isTablet ?? false)
		roid.windowClose();
		@else
		window.parent.popUpWinClose("");
		@endif
	});
});

@if ((int) request('comp') === 1)
	//登録して帰ってきたときの処理
	@if ($isTablet ?? false)
	roid.windowClose();
	@else
	window.parent.popUpWinReloadClose("");
	@endif
@endif
</script>
@endsection

@section('content')
@php
	$mailType = (string) ($template?->mail_type ?? '');
@endphp
<x-ui.card title="テンプレート登録" class="mb-0">

@if ($categories->isNotEmpty())

<form action="{{ route('legacy.promocion.mail_mag.mail_template_register') }}" method="post" name="form1" id="form" class="form" onsubmit="return submitChk()">
@csrf
<div class="grid gap-4">
	<x-ui.field label="カテゴリ" for="tb_mail_template_category_cd" required>
	<select name="tb_mail_template_category_cd" id="tb_mail_template_category_cd" class="selectBox ui-select">
	<option value="">&nbsp;</option>
	@foreach ($categories as $category)
	<option value="{{ $category->cd }}"@selected((string) ($template?->tb_mail_template_category_cd) === (string) $category->cd)>{{ $category->name }}</option>
	@endforeach
	</select>
	</x-ui.field>

	<x-ui.field label="タイプ" required>
	<div class="flex flex-wrap gap-5">
	<x-ui.radio name="mail_type" id="mail_type1" class="checkBtn selectMailType" value="" :checked="$mailType === ''">通常</x-ui.radio>
	<x-ui.radio name="mail_type" id="mail_type2" class="checkBtn selectMailType" value="deco" :checked="$mailType === 'deco'">デコ</x-ui.radio>
	</div>
	</x-ui.field>

	<x-ui.input name="title" id="title" label="タイトル" :value="$template?->title" required />

	<x-ui.field label="内容" for="naiyou" required>
	{{-- 置き換えタグ: 名前, 苗字 (設定時), ID, 誕生月日, 住所, 電話番号, スタンプ数・ポイント数・最終来店日・ランク (機能が有効な場合), 追加項目 --}}
	<x-ui.alert variant="info" class="mb-3">
	<ul class="env-tags">
	@foreach ($replaceTags as $tag)
		<li><input value="{{ '{' . $tag['word'] . '}' }}" type="text" readonly="readonly" class="env-tag" onclick="this.select(0,this.value.length)" aria-label="置換タグ {{ $tag['label'] }}" /> と入力された箇所には顧客の<strong class="text-danger">{{ $tag['label'] }}</strong>が挿入されます。@if (! empty($tag['note']))<br /><span class="text-muted">{{ $tag['note'] }}</span>@endif</li>
	@endforeach
	</ul>
	</x-ui.alert>
	<div class="normalMailArea">
	<textarea name="naiyou" id="naiyou" class="mceNoEditor ui-textarea" cols="30" rows="16">{{ $mailType === '' ? $template?->naiyou : '' }}</textarea>
	</div>
	<div class="decoMailArea">
	<textarea name="naiyou_deco" id="naiyou_deco" style="width: 15em;" cols="30" rows="20" aria-label="内容 (デコ)">{{ $mailType === 'deco' ? $template?->naiyou : '' }}</textarea>
	</div>
	<p class="mt-2 text-[13px] text-muted">※ 他ページで表示されている文章をコピー&ペーストなどで張り付けた場合、改行などが行われないなどの挙動が発生する場合がありますのでご注意ください。</p>
	</x-ui.field>
</div>

<div class="mt-5 flex flex-wrap justify-end gap-2 border-t border-line pt-4">
<x-ui.button id="popCloseBtn" value="閉じる">閉じる</x-ui.button>
<x-ui.button variant="primary" type="submit" value="この内容で登録する" icon="check">この内容で登録する</x-ui.button>
</div>
@if ($template)
<input type="hidden" name="cd" value="{{ $template->cd }}" />
@endif
</form>

@else
<x-ui.alert variant="danger">カテゴリ登録がありません。<br />カテゴリの登録を行って下さい。</x-ui.alert>
<input type="hidden" name="tb_mail_template_category_cd" id="tb_mail_template_category_cd" value="" />
@endif

</x-ui.card>
@endsection
