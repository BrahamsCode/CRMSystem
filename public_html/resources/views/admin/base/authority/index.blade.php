{{-- 権限管理: system/category0/config/authority.php
     UI moderna (x-ui.*, 2026-12-01; S5 en préstamo): selector de grupo en tarjeta y #kengen_data (AJAX de
     ajax_group_authority.php) en otra; mismo form1, mismos endpoints y mensaje #mess (ahora x-ui.alert). --}}
@extends('layouts.legacy')

@section('title', '権限管理 - ' . $siteName)

@section('menu', 'base')

@section('css')
<style type="text/css"><!--
.tipTitle {
	position: relative;
}
.tipComment {
	display: block;
	position: absolute;
	top: 100%;
	left: 0;
	z-index: 10;
	width: 300px;
	max-width: 70vw;
	padding: 8px 10px;
	background: var(--crm-surface);
	color: var(--crm-ink);
	border: 1px solid var(--crm-line-strong);
	border-radius: var(--crm-radius-ctl);
	box-shadow: var(--crm-shadow-md);
	font-size: 12px;
	font-weight: 400;
}
.tipTitle .tipComment {
	display: none;
}
.tipTitle:hover .tipComment {
	display: block;
}
--></style>
<link rel="stylesheet" type="text/css" href="/system/css/popInline.css">
@endsection

@section('js')
<script type="text/javascript" src="/system/js/popInline.js"></script>
<script type="text/javascript">
$(document).ready(function() {
	$(".ac1").accordion('option', 'active', 0);
	//ポップアップ用
	popIni();
});

function getGroupData() {
	var gcd = $("#staff_group").val();
	if (gcd == "") {
		$("#kengen_data").empty();
	} else {
		$.get("ajax_group_authority.php",{
			gcd:gcd
		}, function(resp){
			if (resp != '') {
				$("#kengen_data").html(resp);
			}
		});
	}
}

function submitForm() {
	var data = $("#form1").serialize();
	$.ajax({
		url: "ajax_group_authority_register.php",
		type: 'POST',
		data: data,
		success: function(resp){
			if (resp == '') {
				$("#mess").html('登録しました。').show();
				setTimeout('hideMess()', 2000);
			}
		}
	});
}

function hideMess() {
	$("#mess").hide().html('');
}
</script>
@endsection

@section('content')
<x-ui.page-header title="権限一覧" />

<form name="form1" id="form1" action="authority.php">

<x-ui.card class="mb-5">
<x-ui.field label="グループ" for="staff_group" class="mb-0">
<select name="staff_group" id="staff_group" class="ui-select w-auto min-w-56" onchange="getGroupData();">
<option value="">▼グループ選択</option>
@foreach ($groups as $group)
<option value="{{ $group->cd }}" >{{ $group->name }}</option>
@endforeach
</select>
</x-ui.field>
</x-ui.card>

<div id="kengen_data"></div>

<input type="hidden" name="act" value="update">
</form>

<div id="mess" class="ui-alert ui-alert--success mt-4" role="status" style="display:none;"></div>
@endsection
