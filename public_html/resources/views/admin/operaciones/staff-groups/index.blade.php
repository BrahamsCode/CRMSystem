{{-- Legacy: system/category5/staff/staff_group.php + staff_group_frm.php (スタッフグループ設定).
     Una sola pantalla: formulario de alta/edición arriba y lista con 修正・削除 y ▲▼ abajo.
     UI moderna (x-ui.*, 2026-12-01): alta/edición en tarjeta y lista en tabla; mismos formularios (form1, form_<n>) y confirmaciones.
     Variables:
       $group    StaffGroup|null  el grupo en edición (?cd=), o null en alta
       $groups   colección de StaffGroup activos en orden (rank)
       $siteName nombre del sitio para el <title> --}}
@extends('layouts.legacy')

@php($pageTitle = 'スタッフグループ')

@section('menu', 'operaciones')

@section('title', $pageTitle.'管理 - '.($siteName ?? ''))

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac1").accordion('option', 'active', 0);
});

function submitChk () {

	if(document.form1.name.value == ""){
		alert("{{ $pageTitle }}名が空白です。\n\n{{ $pageTitle }}名をご記入下さい。");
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
<x-ui.page-header :title="$pageTitle . '管理'" />

<form method="post" name="form1" id="form1" class="form" action="{{ $group ? route('admin.operaciones.staff-groups.update', $group->cd) : route('admin.operaciones.staff-groups.store') }}" onsubmit="return submitChk()">
@csrf
@if ($group)
@method('PUT')
@endif
<x-ui.card :title="$pageTitle . ' 登録'" class="mb-5">
<div class="ui-grid op-form">
<div class="ui-field"><label class="ui-field__label" for="name">{{ $pageTitle }}名</label><div class="op-form__ctl">
<input type="text" name="name" id="name" class="writeArea ui-input" value="{{ old('name', $group?->name) }}" />
</div></div>
</div>
<x-slot:footer>
<div class="btnBox">
@if ($group)
<input type="submit" name="enter" id="revise" class="ui-btn ui-btn--primary" value="この内容で修正する" />
<input type="hidden" name="cd" value="{{ $group->cd }}" />
@else
<input type="submit" name="enter" id="reivse" class="ui-btn ui-btn--primary" value="この内容で登録する" />
@endif
</div>
</x-slot:footer>
</x-ui.card>
</form>

<x-ui.card :title="$pageTitle . '一覧'" flush>
<div class="form">
@if ($groups->isNotEmpty())
<p class="m-0 px-5 pt-4 text-sm text-muted">{{ $groups->count() }}件</span>の該当結果を表示しています。</p>
<div class="ui-table-wrap mt-3 rounded-none border-x-0 border-b-0 shadow-none">
<table class="ui-table">
<thead>
	<tr>
		<th scope="col">{{ $pageTitle }}名</th>
		<th scope="col">修正・削除</th>
		<th scope="col">並び</th>
	</tr>
</thead>
<tbody>
@foreach ($groups as $row)
@php($memCnt = $loop->iteration)
	<tr>
	<td>{{ $row->name }}</td>
	<td class="whitespace-nowrap">
	<span class="inline-flex gap-2">
	<a href="{{ route('admin.operaciones.staff-groups.index', ['cd' => $row->cd]) }}" class="ui-btn ui-btn--sm">修正</a>
	<a href="javascript:void(0)" onclick="submitChk2({{ $memCnt }}); return false;" class="ui-btn ui-btn--sm ui-btn--danger">削除</a>
	</span>
	<form method="post" name="form_{{ $memCnt }}" id="form_{{ $memCnt }}" class="displayNone" action="{{ route('admin.operaciones.staff-groups.destroy', $row->cd) }}">
	@csrf
	@method('DELETE')
	<input type="hidden" name="cd" class="btn" value="{{ $row->cd }}">
	<input type="submit" name="delete" class="btn" value="削除する">
	</form>
	</td>
	<td class="whitespace-nowrap">
	<span class="op-sort">
	<span class="op-sort__n">{{ $loop->iteration }}</span>
@unless ($loop->first)
	<a href="{{ route('admin.operaciones.staff-groups.sort', ['thisCd' => $row->cd, 'kind' => 'up']) }}" class="ui-btn ui-btn--sm ui-btn--ghost" aria-label="上へ">▲</a>
@endunless
@unless ($loop->last)
	<a href="{{ route('admin.operaciones.staff-groups.sort', ['thisCd' => $row->cd, 'kind' => 'down']) }}" class="ui-btn ui-btn--sm ui-btn--ghost" aria-label="下へ">▼</a>
@endunless
	</span>
	</td>
  </tr>
@endforeach
</tbody>
</table>
</div>
@else
<x-ui.empty icon="inbox" :title="$pageTitle . 'は登録されていません。'" />
@endif
</div>
</x-ui.card>
@endsection
