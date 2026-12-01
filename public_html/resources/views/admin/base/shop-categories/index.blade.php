{{-- 店舗グループ: system/category0/shop/shop_category.php (+ shop_category_frm.php)
     UI moderna (x-ui.*, 2026-12-01; S5 en préstamo): alta/edición en tarjeta y lista en tabla con ▲▼; mismos formularios
     (form1, form_<n>), URL literales del legacy (shop_category.php) y confirmaciones. --}}
@extends('layouts.legacy')

@section('title', '店舗グループ管理 - ' . $siteName)

@section('menu', 'base')

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac2").accordion('option', 'active', 0);
});
</script>

<script type="text/javascript">

function submitChk () {

	if(document.form1.title.value == ""){
		alert("店舗グループ名が空白です。\n\n店舗グループ名をご記入下さい。");
		return false;
	}

	var flg = confirm ( "この内容で登録してもよろしいですか？\n\n書き直す場合は['キャンセル']ボタンを押して下さい");
	return flg;
}


function submitChk2 (val) {
	element = eval("document.form_" + val);

	var flg = confirm ( "削除してもよろしいですか？\n\n削除しない場合は['キャンセル']ボタンを押して下さい");

	if(flg){
		element.submit();
	}
}

</script>
@endsection

@section('content')
<x-ui.page-header title="店舗グループ管理" />

<form method="post" name="form1" id="form1" class="form" action="shop_category.php" onsubmit="return submitChk()">
<x-ui.card title="店舗グループ 登録" class="mb-5">
<div class="ui-grid op-form">
<div class="ui-field"><label class="ui-field__label" for="title">店舗グループ名</label><div class="op-form__ctl">
<input type="text" name="title" id="title" class="writeArea ui-input" value="{{ $title }}" />
</div></div>
</div>
<x-slot:footer>
<div class="btnBox">
@if ($edit)
<input type="submit" name="enter" id="revise" class="ui-btn ui-btn--primary" value="この内容で修正する" />
<input type="hidden" name="act" value="up" />
<input type="hidden" name="cd" id="cd" value="{{ $edit->cd }}" />
@else
<input type="submit" name="enter" id="reivse" class="ui-btn ui-btn--primary" value="この内容で登録する" />
<input type="hidden" name="act" value="new" />
@endif
</div>
</x-slot:footer>
</x-ui.card>
</form>

<x-ui.card title="店舗グループ一覧" flush>
<div class="form">
@if ($rows->isNotEmpty())
<p class="m-0 px-5 pt-4 text-sm text-muted">{{ $rows->count() }}件</span>の該当結果を表示しています。</p>
<div class="ui-table-wrap mt-3 rounded-none border-x-0 border-b-0 shadow-none">
<table class="ui-table">
<thead>
	<tr>
		<th scope="col">店舗グループ名</th>
		<th scope="col">修正・削除</th>
		<th scope="col">並び</th>
	</tr>
</thead>
<tbody>
@foreach ($rows as $i => $row)
	<tr>
	<td>{{ $row->title }}</td>
	<td class="whitespace-nowrap">
	<span class="inline-flex gap-2">
	<a href="shop_category.php?cd={{ $row->cd }}" class="ui-btn ui-btn--sm">修正</a>
	<a href="javascript:void(0)" onclick="submitChk2({{ $i + 1 }}); return false;" class="ui-btn ui-btn--sm ui-btn--danger">削除</a>
	</span>
	<form method="post" name="form_{{ $i + 1 }}" id="form_{{ $i + 1 }}" class="displayNone" action="./shop_category.php">
	<input type="hidden" name="act" class="btn" value="del">
	<input type="hidden" name="cd" class="btn" value="{{ $row->cd }}">
	<input type="submit" name="delete" class="btn" value="削除する">
	</form>
	</td>
	<td class="whitespace-nowrap">
	<span class="op-sort">
	<span class="op-sort__n">{{ $i + 1 }}</span>
	<a href="#" class="ui-btn ui-btn--sm ui-btn--ghost" aria-label="上へ" onclick="location.href='shop_category.php?page=&kensu=&thisCd={{ $row->cd }}&thisRow={{ $row->sort }}&kind=up&page=&pcd='; return false;">▲</a>
	<a href="#" class="ui-btn ui-btn--sm ui-btn--ghost" aria-label="下へ" onclick="location.href='shop_category.php?page=&kensu=&thisCd={{ $row->cd }}&thisRow={{ $row->sort }}&kind=down&page=&pcd='; return false;">▼</a>
	</span>
	</td>
  </tr>
@endforeach
</tbody>
</table>
</div>
@else
<x-ui.empty icon="inbox" title="店舗グループは登録されていません。" />
@endif
</div>
</x-ui.card>
@endsection
