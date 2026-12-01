{{-- ショートカット管理 (登録できる機能一覧): system/category0/config/bookmark_list.php.
     UI moderna (paso 1): mismos formularios (form1 con bookmark_<cd>=1 y act_flg=koushin; resetForm con act_flg=reset)
     y el mismo JS (.submitBtn con frm/mess → jConfirm → submit). --}}
@extends('layouts.legacy')

@section('title', 'ショートカット管理 - ' . $siteName)

@section('menu', 'base')

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac1").accordion('option', 'active', 0);

	$(".submitBtn").click(function(){
		targetFrom = $(this).attr("frm");
		mess = $(this).attr("mess");

		jConfirm(mess,'確認', function(r){
			if(r == true){
				$("#"+targetFrom).submit();
			}
		});
	});
});
</script>
@endsection

@section('content')
<x-ui.card title="登録できる機能一覧" description="画面上部に配置する、各機能へのショートカットを選択して登録します。登録したい機能にチェックを入れて更新ボタンを押してください。">
<x-slot:actions>
<x-ui.button href="bookmark.php" icon="bookmark" variant="ghost">ショートカット登録済み一覧へ</x-ui.button>
</x-slot:actions>

@if ($groups)
<form action="" method="post" name="form1" id="form1">
<div class="ui-actions mb-4">
<x-ui.button variant="primary" class="submitBtn" frm="form1" mess="更新してよろしいですか？" value="更新" icon="check">更新</x-ui.button>
</div>
@foreach ($groups as $group)
<section class="crm-bm-group">
<h3>{{ $group['name'] }}</h3>
@foreach ($group['children'] as $child)
<h4>{{ $child['name'] }}</h4>
<ul class="crm-bm-items">
@foreach ($child['rows'] as $row)
<li><label class="crm-bm-item"><input type="checkbox" name="bookmark_{{ $row->cd }}" value="1"{!! (int) $row->bookmark_flg === 1 ? ' checked="checked"' : '' !!} /><span><strong>{{ $row->title }}</strong><small>{{ $row->naiyou }}</small></span></label></li>
@endforeach
</ul>
@endforeach
</section>
@endforeach

<div class="ui-actions">
<x-ui.button variant="primary" class="submitBtn" frm="form1" mess="更新してよろしいですか？" value="更新" icon="check">更新</x-ui.button>
</div>
<input type="hidden" name="act_flg" value="koushin" />
</form>
@else
<x-ui.empty icon="bookmark" title="登録されているリストが存在しません。" />
@endif

<x-slot:footer>
<form action="" method="post" name="resetForm" id="resetForm">
<x-ui.button size="sm" variant="ghost" class="submitBtn" frm="resetForm" mess="初期化してよろしいですか？" value="設定を初期化する" icon="trash">設定を初期化する</x-ui.button>
<input type="hidden" name="act_flg" value="reset" />
</form>
</x-slot:footer>
</x-ui.card>

<div id="mess" class="displayNone" role="status"></div>
@endsection
