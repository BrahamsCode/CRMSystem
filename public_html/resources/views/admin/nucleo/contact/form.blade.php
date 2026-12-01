{{-- 要望・お問い合わせ [入力]: system/contact/index.php (ventana emergente de お問合せ en la cabecera).
     UI moderna (paso 1): mismos campos (name/id), valores, action y JS del límite de 400 caracteres. --}}
@extends('layouts.legacy-popup')

@section('title', '要望・お問い合わせ - ' . $siteName)

@section('js')
<script type="text/javascript">
$(document).ready(function(){
	// テキストエリアに文字数制限をかける (400文字; BackSpace, flechas y Delete siguen funcionando)
	var textarea = $('#comment');
	textarea.bind("keydown keyup keypress click", function(e){
		var max  = 400
		  , code = e.keyCode;
		return ($(this).val().length < max || (code == 8 || code == 37 || code == 38 || code == 39 || code == 40 || code == 46));
	});
});
</script>
@endsection

@section('content')
<form method="post" name="form1" id="form1" action="/system/contact/index.php">
@csrf
<x-ui.card title="要望・お問い合わせ" description="※マークがある項目は、必須項目です。（空白にはしないで下さい）">
@isset($error)
<x-ui.alert variant="danger">{{ $error }}</x-ui.alert>
@endisset

<fieldset class="m-0 border-0 p-0">
<legend class="sr-only">要望・お問い合わせフォーム</legend>

<div class="ui-grid">
<x-ui.field label="会社名/屋号" for="kaishamei">
<p class="ui-static">{{ $data['kaishamei'] }}</p><input type="hidden" name="kaishamei" id="kaishamei" value="{{ $data['kaishamei'] }}" />
</x-ui.field>

<x-ui.field label="店舗名" for="tb_shop_cd">
@if ($isMaster)
<select name="tb_shop_cd" id="tb_shop_cd" class="ui-select">@foreach ($shops as $cd => $name)<option value="{{ $cd }}"{!! (string) $cd === $data['tb_shop_cd'] ? ' selected="selected"' : '' !!} >{{ $name }}</option>
@endforeach</select>
@else
<p class="ui-static">{{ $shops[(int) $data['tb_shop_cd']] ?? '' }}<input type="hidden" name="tb_shop_cd" id="tb_shop_cd" value="{{ $data['tb_shop_cd'] }}" /></p>
@endif
</x-ui.field>

<x-ui.input name="tantou_name" label="担当者名" :value="$data['tantou_name']" autocomplete="name" />
<x-ui.input name="tantou_name_kana" label="担当者名(カナ)" :value="$data['tantou_name_kana']" />
</div>

<x-ui.field label="お問い合わせ内容">
<ul class="ui-choices">
@foreach (\App\Http\Controllers\Admin\Nucleo\ContactController::TYPES as $i => $type)
<li><label class="ui-check" for="type{{ $i + 1 }}"><input type="radio" name="type" id="type{{ $i + 1 }}" class="checkBtn" value="{{ $type }}"{!! $data['type'] === $type ? ' checked="checked"' : '' !!} /><span>{{ $type }}</span></label></li>
@endforeach
</ul>
</x-ui.field>

<x-ui.textarea name="comment" id="comment" label="本文" required rows="6" help="最大400文字">{{ $data['comment'] }}</x-ui.textarea>
</fieldset>

<x-slot:footer>
@include('admin.nucleo.contact._close')
<input type="hidden" name="domain" value="{{ $data['domain'] }}">
<input type="hidden" name="act" value="up">
<x-ui.button variant="primary" type="submit" name="enter" id="enter" value="送信内容の確認" iconRight="arrow-right">送信内容の確認</x-ui.button>
</x-slot:footer>
</x-ui.card>
</form>
@endsection
