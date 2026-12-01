{{--
	スタンプデザイン管理 — legacy: system/category3/stamp/stamp_pattern.php
	Variables: $patterns (tb_stamp_pattern con disp_flg '1', por narabi)
	Imágenes: /hp/uploads/c4/stamp/<cd>.gif (archivos de producción en Storage; ruta /hp/uploads de S1).
	UI moderna (paso 1): x-ui.card/section/alert; cada スタンプ en una tarjeta (rejilla, en vez de 5 por fila de tabla); mismos
	.sentaku / .default, ids y validate_form.
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', 'スタンプデザイン管理' . ' - ' . $siteName)

@php
	$perLine = 5; // 一行で表示するスタンプ数
	$count = $patterns->count();
@endphp

@section('css')
<style>
.sp-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(104px, 1fr)); gap: 10px; }
.sp-item { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 10px 8px; border: 1px solid var(--crm-line); border-radius: var(--crm-radius-ctl); background: var(--crm-surface-2); }
.sp-img { display: grid; place-items: center; width: 64px; height: 64px; border-radius: 6px; background: #fff; cursor: pointer; }
.sp-img img { max-width: 100%; max-height: 100%; }
.sp-opt { display: flex; align-items: center; gap: 6px; font-size: 13px; cursor: pointer; }
.sp-item:has(.sentaku:checked) { border-color: var(--crm-accent); background: var(--crm-accent-soft); }
</style>
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac6").accordion('option', 'active', 0);
	window.scroll(0,0);

	check_elements();

	$(".sentaku").click(function(){
		check_elements();
	});
});

var stamp_max = 10;
var total_checked;

// チェックボックスとラジオボタンのdisable/enable切り替え (attr("checked") del jQuery antiguo → prop)
function check_elements() {
	total_checked = 0;
	$(".sentaku").each(function(){
		cd = $(this).val();
		if ($(this).prop("checked")) {
			total_checked++;
			$("#default_"+cd).prop("disabled", false);
		} else {
			$("#default_"+cd).prop("checked", false);
			$("#default_"+cd).prop("disabled", true);
		}
	});
	if (total_checked >= stamp_max) {
		$(".sentaku").each(function(){
			if (!$(this).prop("checked")) {
				$(this).prop("disabled", true);
			}
		});
	} else {
		$(".sentaku").prop("disabled", false);
	}
}

// フォームのバリデーション
function validate_form() {
	if (total_checked == 0){
		alert ("スタンプを選択して下さい。");
		return false;
	}

	if (!$(".default:checked").val()) {
		alert ("デフォルトスタンプを選択して下さい。");
		return false;
	}

	return true;
}
</script>
@endsection

@section('content')
<x-ui.card title="スタンプデザイン管理">
@if ($count > 0)
<form method="post" name="form1" id="form1" class="form" action="{{ route('admin.promocion.stamps.pattern.update') }}" onsubmit="return validate_form()">
@csrf

<p class="text-[13px]">選択…MYページでお客様が選択できるスタンプデザインを10個まで選択できます。<br />
設定…MYページで選択がない場合に表示される初期設定のスタンプデザインです。</p>

<x-ui.alert variant="warning" class="my-4">※複数のお店がある場合も共通のデザインとなりますので、変更の際はご注意ください。</x-ui.alert>

<x-ui.section title="スタンプ選択" :level="3">
<div class="sp-grid">
@foreach ($patterns as $i => $pattern)
	<div class="sp-item">
		<label for="sentaku_{{ $pattern->cd }}" class="sp-img"><img src="/hp/uploads/c4/stamp/{{ $pattern->cd }}.gif" alt="ｽﾀﾝﾌﾟ {{ $pattern->cd }}"></label>
		<label class="sp-opt"><input type="checkbox" class="sentaku" name="sentaku[{{ $pattern->cd }}]" id="sentaku_{{ $pattern->cd }}" value="{{ $pattern->cd }}" @if ((string) $pattern->pic_shop_flg === '1') checked @endif/> 選択</label>
		<label class="sp-opt"><input type="radio" class="default" name="default" id="default_{{ $pattern->cd }}" value="{{ $pattern->cd }}" @if ((string) $pattern->pic_default === '1') checked @else disabled @endif/> 設定</label>
	</div>
@endforeach
</div>
</x-ui.section>

<div class="mt-5 flex justify-end border-t border-line pt-4">
<input type="hidden" name="act" id="act" value="up">
<x-ui.button variant="primary" type="submit" name="send" id="send" value="更新" icon="check">更新</x-ui.button>
</div>

</form>
@else
<x-ui.empty icon="inbox" title="スタンプ柄データはあかりません。" />
@endif
</x-ui.card>
@endsection
