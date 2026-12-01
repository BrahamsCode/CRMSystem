{{-- ショートカット管理 (登録済み一覧, ordenable): system/category0/config/bookmark.php.
     UI moderna (paso 1): mismo JS (sortable de jQuery UI sobre #bookmarkList > li.ui-state-default[cd], AJAX a
     ajax_bookmark.php con bm_<cd>=<orden>, aviso en #result > .tsuchiArea, containment .wrap). --}}
@extends('layouts.legacy')

@section('title', 'ショートカット管理 - ' . $siteName)

@section('menu', 'base')

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac1").accordion('option', 'active', 0);
});

$(function() {
	$("#bookmarkList").sortable({
		axis: 'y',
		containment: '.wrap',
		placeholder: 'ui-state-highlight',

		stop: function(event, ui) {
			rankReturn = "";
			for(var i=0; i<$("#bookmarkList .ui-state-default").length; i++){
				rankReturn += "bm_"+$("#bookmarkList .ui-state-default:eq("+i+")").attr('cd')+"="+(i+1)+"&";
			}

			$.ajax({
				type: "POST",
				url: "ajax_bookmark.php",
				data: rankReturn,
				success: function(data){
					$("#result").html('<div class="tsuchiArea">表示順を更新しました。</div>');
					$(".tsuchiArea").animate({
						opacity: "toggle"
					}, 1500 , "easeInQuart");
				}
			});
		}
	});
});
</script>
@endsection

@section('content')
<div id="result" class="crm-toast-area" role="status" aria-live="polite"></div>

<x-ui.card title="登録ショートカット一覧">
<x-slot:actions>
<x-ui.button href="bookmark_list.php" icon="plus" variant="ghost">ショートカット登録できる機能一覧へ</x-ui.button>
</x-slot:actions>

<x-ui.alert variant="info">※現在登録してあるショートカットの一覧です。ドラッグして表示順番を入れ替える事が可能です。<br />※また順番の変更は、当画面から遷移した時点で入れ替わります。</x-ui.alert>

@if ($rows->isNotEmpty())
<ul id="bookmarkList" class="crm-sortable">
@foreach ($rows as $row)
<li class="ui-state-default" cd="{{ $row->cd }}">
<span class="crm-sortable__grip" aria-hidden="true">{!! \App\Support\Ui\Icons::svg('chevrons-up-down', 18) !!}</span>
<span class="crm-sortable__body"><strong>{{ $row->title }}</strong><span>{{ $row->naiyou }}</span></span>
</li>
@endforeach
</ul>
@else
<x-ui.empty icon="bookmark" title="登録されているリストが存在しません。">
<x-ui.button href="bookmark_list.php" variant="primary" icon="plus">ショートカット登録できる機能一覧へ</x-ui.button>
</x-ui.empty>
@endif
</x-ui.card>

<div id="mess" class="displayNone" role="status"></div>
@endsection
