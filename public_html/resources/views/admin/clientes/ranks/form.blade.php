{{-- Legacy: system/category1/rank/customer_rank_frm.php (incluido por kingaku_rank_new.php / kingaku_rank_update.php /
     raiten_rank_new.php / raiten_rank_update.php).
     Variables:
       $siteName  nombre del sitio (<title>)
       $type      'kingaku' (使用金額ランク) | 'raiten' (来店回数ランク)
       $rank      ?Model rango que se edita (cd, name, jyouken1, jyouken2, hyouji_flg) o null en el alta
     Errores de validación (RankRequest) en $errors con las claves 'name' y 'jyouken'.
--}}
@php
    $title = ['kingaku' => '使用金額ランク', 'raiten' => '来店回数ランク'][$type];
    $rankName = ['kingaku' => '使用金額', 'raiten' => '来店回数'][$type];
    $rankUnit = ['kingaku' => '円', 'raiten' => '回'][$type];
    $mode = $rank ? '更新' : '新規登録';
    $hyoujiFlg = (string) old('hyouji_flg', $rank?->hyouji_flg);
@endphp
@extends('layouts.legacy')

@section('menu', 'clientes')

@section('title', $title . ' - ' . $siteName)

@section('js')
<script type="text/javascript">
<!--

// =================================================================================================
// 数字入力チェック
// =================================================================================================

function replace_value(data) {

	data.value = data.value.replace(/[^0-9\.]/g, '');

}

function numbersonly(myfield, e, dec) {

	var key,keychar;

	if (window.event)
	   key = window.event.keyCode;
	else if (e)
	   key = e.which;
	else
	   return true;
	keychar = String.fromCharCode(key);

	// control keys
	if ((key==null) || (key==0) || (key==8) ||
	    (key==9) || (key==13) || (key==27) )
	   return true;

	// numbers
	else if ((("0123456789").indexOf(keychar) > -1))
	   return true;

	// decimal point jump
	else if (dec && (keychar == "."))
		{
			if ( (myfield.value).indexOf(keychar) > -1 ) {
				return false;
			} else {
				return true;
			}
		}
	else
	   return false;

}

-->
</script>
@endsection

@section('content')
<form method="post" name="form1" id="form1" action="{{ $rank ? route('admin.clientes.ranks.update', [$type, $rank->cd]) : route('admin.clientes.ranks.store', $type) }}">
@csrf
@if ($rank)
@method('PUT')
@endif
<x-ui.card :title="'顧客ランク ' . $mode" :description="$title">
<fieldset class="m-0 border-0 p-0">
<legend class="sr-only">{{ $title }}</legend>

<x-ui.field label="表示フラグ">
<ul class="ui-choices">
<li><label class="ui-check" for="hyouji_flg1"><input type="radio" name="hyouji_flg" id="hyouji_flg1" class="checkBtn" value="1" @checked($hyoujiFlg != '9') /><span>表示</span></label></li>
<li><label class="ui-check" for="hyouji_flg2"><input type="radio" name="hyouji_flg" id="hyouji_flg2" class="checkBtn" value="9" @checked($hyoujiFlg == '9') /><span>非表示</span></label></li>
</ul>
</x-ui.field>

<x-ui.input name="name" label="ランク名" :value="old('name', $rank?->name)" required />

<x-ui.field label="適用条件" for="jyouken1" required :error="$errors->first('jyouken')" class="mb-0">
<div class="flex flex-wrap items-center gap-2">
<span>期間内の{{ $rankName }}が</span>
<input type="text" name="jyouken1" id="jyouken1" class="ui-input w-32 tnum" value="{{ old('jyouken1', $rank?->jyouken1) }}" maxlength="9" inputmode="numeric" onKeyPress="return numbersonly(this, event)" onkeyup="replace_value(this)" onmouseover="replace_value(this)" onchange="replace_value(this)" @if ($errors->has('jyouken')) aria-invalid="true" @endif /><span>{{ $rankUnit }}以上</span>
<span class="text-faint">～</span>
<label for="jyouken2" class="sr-only">適用条件 (上限)</label>
<input type="text" name="jyouken2" id="jyouken2" class="ui-input w-32 tnum" value="{{ old('jyouken2', $rank?->jyouken2) }}" maxlength="9" inputmode="numeric" onKeyPress="return numbersonly(this, event)" onkeyup="replace_value(this)" onmouseover="replace_value(this)" onchange="replace_value(this)" @if ($errors->has('jyouken')) aria-invalid="true" @endif /><span>{{ $rankUnit }}未満</span>
</div>
</x-ui.field>
</fieldset>

<x-slot:footer>
<input type="hidden" name="cd" id="cd" value="{{ $rank?->cd }}" />
<input type="hidden" name="act" id="act" value="{{ $rank ? 'update' : 'new' }}" />
<x-ui.button variant="ghost" name="dummy_back_input" id="dummy_back_input" value="　　一覧に戻る　　" onclick="document.back_btn.submit()" icon="chevron-left">一覧に戻る</x-ui.button>
<x-ui.button variant="primary" name="enter" id="enter" class="btn" value="この内容で登録する" onclick="document.form1.submit()" icon="check">この内容で登録する</x-ui.button>
</x-slot:footer>
</x-ui.card>
</form>

<form name="back_btn" id="back_btn" action="{{ route('admin.clientes.ranks') }}" method="get" class="displayNone">
</form>
@endsection
