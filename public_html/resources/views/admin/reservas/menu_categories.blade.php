{{--
    Legacy: system/category9/yoyaku/yoyaku_koumoku_category.php (予約項目カテゴリ管理, ventana emergente sin yoyaku_navi).
    Variables:
      $category  ?ReservationMenuCategory  categoría que se edita (?cd=) o null en el alta
    La lista (ajax_yoyaku_koumoku_category.php) se carga por AJAX: admin.reservas.menu-categories.list,
    .sort, .toggle y .destroy (devuelven la lista actualizada).
    UI moderna (paso 1, S3 en préstamo de S2): x-ui.card/field/button; mismos form1 (submitChk), .tableDisp (AJAX),
    statusControl / rHref y 戻る a メニュー. Sin popInline.css del legacy (esta ventana no abre otras).
--}}
@extends('layouts.legacy-popup')

@section('title', '予約項目カテゴリ管理')

@section('css')
@include('admin.reservas.settings._estilos')
@endsection

@section('js')
<script type="text/javascript">

function submitChk(){

	if(!$("#name").val()){
		alert("入力がありません。");
		return false;
	}

	var flg = confirm ( "この内容で登録してもよろしいですか？\n\n書き直す場合は['キャンセル']ボタンを押して下さい");
	return flg;
}

// Legacy: .load("ajax_yoyaku_koumoku_category.php", {send_type, send_targetCd, send_vl}).
// Ahora cada acción tiene su ruta (admin.reservas.menu-categories.list / .sort / .toggle / .destroy).
var categoryListUrl = @json(route('admin.reservas.menu-categories.list'));
var categoryUrls = {
	sort: @json(route('admin.reservas.menu-categories.sort', '__CD__')),
	toggle: @json(route('admin.reservas.menu-categories.toggle', '__CD__')),
	destroy: @json(route('admin.reservas.menu-categories.destroy', '__CD__'))
};

function statusControl(type, target_cd, vl){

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

	var url = categoryListUrl;
	var data = {send_type:type, send_targetCd:target_cd, send_vl:vl};
	if(type=="rankup" || type=="rankdown"){
		url = categoryUrls.sort.replace("__CD__", target_cd);
	}else if(type=="hyouji"){
		url = categoryUrls.toggle.replace("__CD__", target_cd);
	}else if(type=="del"){
		url = categoryUrls.destroy.replace("__CD__", target_cd);
		data._method = "DELETE";
	}

	$(".tableDisp").load(url, data);

}

function rHref(val){
	location.href = @json(route('admin.reservas.menu-categories.index')) + "?cd="+val;
}



$(document).ready(function(){
	statusControl("");
});
</script>
@endsection

@section('content')
<x-ui.card title="予約項目カテゴリ管理" class="mb-0">

<x-ui.section :title="$category ? '編集' : '新規登録'" :level="3">
<form action="{{ $category ? route('admin.reservas.menu-categories.update', $category->cd) : route('admin.reservas.menu-categories.store') }}" method="post" name="form1" id="form1" class="form flex flex-wrap items-end gap-3" onsubmit="return submitChk()">
@csrf
@if ($category) @method('PUT') @endif
<x-ui.field label="名称" for="name" class="mb-0 min-w-[200px] flex-1"><input type="text" name="name" id="name" class="inputL ui-input" value="{{ old('name', $category?->name) }}" /></x-ui.field>
<x-ui.button variant="primary" type="submit" value="登録" icon="check">登録</x-ui.button>
@if ($category)
<input type="hidden" name="cd" value="{{ $category->cd }}" />
@endif
</form>
</x-ui.section>

<div class="tableDisp mt-6"></div>

<x-slot:footer>
<x-ui.button value="　戻る　" onclick="location.href='{{ route('admin.reservas.menus.index') }}';" icon="chevron-left" class="mr-auto">戻る</x-ui.button>
</x-slot:footer>
</x-ui.card>
@endsection
