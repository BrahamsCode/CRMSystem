{{-- テンプレート管理 — legacy: system/category3/mail_mag/mail_template.php
	UI moderna (paso 1): x-ui.card; popInline.js se conserva (las ventanas hijas llaman a popUpWinClose/popUpWinReloadClose) con
	inc/_estilos_popinline en lugar de /system/css/popInline.css; la lista sigue cargándose en .tableDisp. --}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', 'テンプレート管理' . ' - ' . $siteName)

@section('css')
@include('admin.promocion.inc._estilos_popinline')
<style>
.sampleDecoView { max-width: 26em; max-height: 120px; overflow: auto; font-size: 12.5px; }
.tpl-rank { display: flex; flex-direction: column; gap: 2px; }
.tpl-rank button { width: 28px; height: 22px; padding: 0; border: 1px solid var(--crm-line); border-radius: 6px; background: var(--crm-surface); color: var(--crm-muted); font-size: 11px; cursor: pointer; }
.tpl-rank button:hover { border-color: var(--crm-accent); color: var(--crm-accent-soft-fg); }
</style>
@endsection

@section('js')
<script type="text/javascript" src="{{ asset('legacy/system/js/popInline.js') }}"></script>
<script type="text/javascript">
function statusControl(cate, type, target_cd, vl){

	if(type=="hyouji"){
		var ret = confirm("表示フラグを変更しますか？");
		if(ret == false){
			type = "";
		}
	}

	if(type=="del"){
		var ret = confirm("本当に削除してよろしいですか？");
		if(ret == false){
			type = "";
		}
	}

	$(".tableDisp").load("{{ route('legacy.promocion.mail_mag.ajax_mail_template') }}",{
		send_cate: cate,
		send_type:type,
		send_targetCd:target_cd,
		send_vl:vl
	});

}

$(document).ready(function() {
	//ポップアップ用
	popIni();

	$("#categoryBtn").click(function(){
		@if ($isTablet ?? false)
			roid.popUp('{{ route('admin.promocion.template-categories.index') }}');
		@else
			openPopWindow("{{ route('admin.promocion.template-categories.index') }}", '400', '');
		@endif
	});

	$("#newTemplateBtn").click(function(){
		@if ($isTablet ?? false)
			roid.popUp('{{ route('admin.promocion.templates.entry') }}');
		@else
			openPopWindow("{{ route('admin.promocion.templates.entry') }}", '650', '');
		@endif
	});

	//一覧をajaxでロードする処理
	statusControl("");

	//select選択でカテゴリ毎の表示用
	$("#categorySelect").change(function(){
		statusControl($(this).val());
	});
});
</script>
@endsection

@section('content')
<x-ui.card title="テンプレート管理" flush>
<x-slot:actions>
<x-ui.button size="sm" id="categoryBtn" value="カテゴリ管理" icon="layers">カテゴリ管理</x-ui.button>
<x-ui.button size="sm" variant="primary" id="newTemplateBtn" value="テンプレート新規登録" icon="plus">テンプレート新規登録</x-ui.button>
</x-slot:actions>
<div class="flex flex-wrap items-center gap-3 border-b border-line px-5 py-3">
<h3 class="text-[14px] font-bold">テンプレート一覧</h3>
@if ($categories->isNotEmpty())
<select name="categorySelect" id="categorySelect" class="ui-select w-auto" aria-label="カテゴリ">
<option value="">全て</option>
@foreach ($categories as $category)
<option value="{{ $category->cd }}">{{ $category->name }}</option>
@endforeach
</select>
@else
<span class="text-muted">カテゴリーが存在しません。</span>
@endif
</div>

<div class="tableDisp"></div>
</x-ui.card>
@endsection
