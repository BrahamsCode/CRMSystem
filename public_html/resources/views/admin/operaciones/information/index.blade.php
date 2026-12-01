{{-- Legacy: system/category5/staff/information.php (インフォメーション管理): alta/edición arriba y los 10
     últimos avisos abajo. El master elige tienda (vacío = 全店舗) y puede modificar los de todas las tiendas;
     el resto ve los de su tienda y los de 全店舗, y solo modifica los de su tienda.
     Textos guardados con LegacyText::input() (get_form2): se pintan con {!! !!}, como el legacy.
     UI moderna (x-ui.*, 2026-12-01): alta/edición en tarjetas con campos en rejilla y lista en x-ui.table; mismos
     campos, ids (#all_checkbox, .checkboxes, #form_<n>) y confirmaciones.
     Variables:
       $information        Information|null  el aviso en edición (?cd=)
       $informations       colección de Information (los 10 últimos visibles, orden update DESC)
       $shopNames          [cd => kaishamei] de las tiendas no borradas (para el 配信条件)
       $shopOptions        [cd => kaishamei] para el selector (todas para master, la suya para el resto)
       $isMaster           bool  rank == 'master'
       $currentShop        Shop|null  tienda de la sesión (para el no master)
       $employmentSystems  lista de textos de tb_employmentsystem (orden cd)
       $belongPosts        lista de textos de tb_belongpost (orden cd)
       $officialPositions  lista de textos de tb_officialposition (orden cd)
       $siteName           nombre del sitio para el <title> --}}
@extends('layouts.legacy')

@section('menu', 'operaciones')

@section('title', 'インフォメーション管理 - '.($siteName ?? ''))

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac1").accordion('option', 'active', 0);
});

function submitChk () {
	if(document.form1.comment.value == ""){
		alert("インフォメーション内容が空白です。\n\nインフォメーション内容をご記入下さい。");
		return false;
	}else{
		var flg = confirm ( "この内容で登録してもよろしいですか？\n\n書き直す場合は[キャンセル]ボタンを押して下さい");
		return flg;
	}
}

function submitChk2 (val) {
	element = eval("document.form_" + val);
	var flg = confirm ( "削除してもよろしいですか？\n\n削除しない場合は[キャンセル]ボタンを押して下さい");
	if(flg){
		element.submit();
	}
}

$(document).ready(function() {
	$("#all_checkbox").click(function(){
		$(".checkboxes").prop("checked", $("#all_checkbox").prop("checked"));
	});
});
</script>
@endsection

@section('content')
@php
    $selectedPositions = $information?->officialPositions() ?? [];
@endphp
<x-ui.page-header title="インフォメーション管理" />

<form method="post" name="form1" id="form1" class="form" action="{{ $information ? route('admin.operaciones.information.update', $information->cd) : route('admin.operaciones.information.store') }}" onsubmit="return submitChk()">
@csrf
@if ($information)
@method('PUT')
@endif

<x-ui.card title="インフォメーション登録" class="mb-5">
<fieldset class="m-0 border-0 p-0">
<legend class="ui-field__label mb-3">同報先検索条件</legend>
<div class="ui-grid op-form">
<div class="ui-field"><span class="ui-field__label">店舗</span><div class="op-form__ctl">
@if ($isMaster)
	<select name="shop_cd" class="ui-select" aria-label="店舗">
		@include('admin.operaciones.partials.options', ['placeholder' => '▼店舗選択', 'options' => $shopOptions, 'selected' => old('shop_cd', $information?->shop_cd)])
	</select>
	<p class="ui-field__help">※店舗を選択しない場合は、全店舗に配信されます。</p>
@else
	{!! e($currentShop?->kaishamei, false) !!}
	<input type="hidden" name="shop_cd" id="shop_cd" value="{{ $currentShop?->cd }}">
@endif
</div></div>
<div class="ui-field"><label class="ui-field__label" for="employmentsystem">雇用形態</label><div class="op-form__ctl">
		<select name="employmentsystem" id="employmentsystem" class="selectBox ui-select">
		@include('admin.operaciones.partials.options', ['placeholder' => '▼雇用形態選択', 'options' => $employmentSystems, 'selected' => old('employmentsystem', $information?->employmentsystem)])
		</select>
</div></div>
<div class="ui-field"><label class="ui-field__label" for="belongpost">所属部署</label><div class="op-form__ctl">
		<select name="belongpost" id="belongpost" class="selectBox ui-select">
		@include('admin.operaciones.partials.options', ['placeholder' => '▼所属部署選択', 'options' => $belongPosts, 'selected' => old('belongpost', $information?->belongpost)])
		</select>
</div></div>
<div class="ui-field op-form__wide"><span class="ui-field__label">役職</span><div class="op-form__ctl">
<ul class="checkBtn">
@foreach ($officialPositions as $i => $position)
<li><input type="checkbox" name="officialposition[]" id="officialposition{{ $i }}" class="checkBtn checkboxes" value="{{ $position }}" @checked(in_array($position, old('officialposition', $selectedPositions), true)) /><label for="officialposition{{ $i }}">{{ $position }}</label></li>
@endforeach
</ul>
		<span class="inline-flex items-center gap-1"><input type="checkbox" name="all_checkbox" id="all_checkbox" class="checkBtn" value="all"><label for="all_checkbox">全て選択</label></span>
</div></div>
</div>
</fieldset>

<fieldset class="m-0 mt-2 border-0 p-0">
<legend class="ui-field__label mb-3">配信内容</legend>
<div class="ui-grid op-form">
<div class="ui-field"><label class="ui-field__label" for="inputM">作成者</label><div class="op-form__ctl">
<input type="text" name="staff_name" id="inputM" class="writeArea ui-input" value="{!! old('staff_name') !== null ? e(old('staff_name')) : $information?->staff_name !!}" />
</div></div>
<div class="ui-field op-form__wide"><label class="ui-field__label" for="comment">インフォメーション内容</label><div class="op-form__ctl">
<input type="text" name="comment" id="comment" class="writeArea ui-input" value="{!! old('comment') !== null ? e(old('comment')) : $information?->comment !!}" />
</div></div>
</div>
</fieldset>

<x-slot:footer>
<div class="btnBox">
@if ($information)
<input type="submit" name="enter" id="revise" class="ui-btn ui-btn--primary" value="この内容で修正する" />
<input type="hidden" name="cd" id="cd" value="{{ $information->cd }}" />
@else
<input type="submit" name="enter" id="reivse" class="ui-btn ui-btn--primary" value="この内容で登録する" />
@endif
</div>
</x-slot:footer>
</x-ui.card>
</form>

<x-ui.card title="インフォメーション一覧" :description="$informations->isNotEmpty() ? '最新から' . $informations->count() . '件の該当結果を表示しています。' : null" flush>
<div class="form">
@if ($informations->isNotEmpty())
<div class="ui-table-wrap rounded-none border-0 shadow-none">
<table class="ui-table">
<thead>
  <tr>
    <th scope="col">No</th>
    <th scope="col">インフォメーション内容</th>
    <th scope="col">配信条件</th>
    <th scope="col">配信者</th>
    <th scope="col">修正・削除</th>
  </tr>
</thead>
<tbody>
@foreach ($informations as $row)
@php
    $memCnt = $loop->iteration;
    $shopName = $shopNames[$row->shop_cd ?? ''] ?? '';
    // 全店舗の aviso solo lo modifica el master
    $canEdit = $shopName !== '' || $isMaster;
@endphp
  <tr>
    <td>{{ $row->cd }}</td>
    <td class="min-w-48">{!! $row->comment !!}</td>
    <td class="min-w-40">
{!! $shopName === '' ? '全店舗' : e($shopName, false) !!}
	@if ($row->belongpost && $row->shop_cd)/ @endif{!! $row->belongpost !!}
	@if ($row->employmentsystem && $row->belongpost)/ @endif{!! $row->employmentsystem !!}
	@if ($row->officialposition && $row->employmentsystem)/ @endif{!! $row->officialposition !!}
    </td>
    <td class="whitespace-nowrap">{!! $row->staff_name !!}</td>
    <td class="whitespace-nowrap">
@if ($canEdit)
<span class="inline-flex gap-2">
<a href="{{ route('admin.operaciones.information.index', ['cd' => $row->cd]) }}" class="ui-btn ui-btn--sm">修正</a>
<a href="javascript:void(0)" onclick="submitChk2({{ $memCnt }}); return false;" class="ui-btn ui-btn--sm ui-btn--danger">削除</a>
</span>
@endif
<form method="post" name="form_{{ $memCnt }}" id="form_{{ $memCnt }}" class="displayNone" action="{{ route('admin.operaciones.information.destroy', $row->cd) }}">
@csrf
@method('DELETE')
<input type="hidden" name="cd" class="btn" value="{{ $row->cd }}">
<input type="submit" name="delete" class="btn" value="削除する">
</form></td>
  </tr>
@endforeach
</tbody>
</table>
</div>
@unless ($isMaster)
<p class="m-0 px-5 py-3 text-sm text-muted">※全店舗配信の同報は管理者から配信されたものなので、修正・削除は管理者のみが行えます。</p>
@endunless
@else
<x-ui.empty icon="inbox" title="インフォメーションは登録されていません。" />
@endif
</div>
</x-ui.card>
@endsection
