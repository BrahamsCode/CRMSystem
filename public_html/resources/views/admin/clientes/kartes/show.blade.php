{{-- Legacy: system/category1/biyou/karute_detail.php?cd= (カルテ 詳細; sin enlace en el menú).
     Variables:
       $siteName      nombre del sitio para el <title>
       $karte         objeto tb_karute + sejutsu_name (JOIN tb_sejutsu_cate)
       $customer      objeto tb_customer (id, name)
       $shopName      kaishamei de la tienda ('全店舗' si tb_shop_cd = -1)
       $uketsukeDate  受付年月日 (Y/m/d) --}}
@extends('layouts.legacy')

@section('menu', 'clientes')
{{-- El legacy pone 「修正」 salvo con register_type=new --}}
@section('title', 'カルテ' . (request('register_type') === 'new' ? ' 新規登録' : ' 修正') . ' - ' . $siteName)

@section('js')
<script type="text/javascript">
$(document).ready(function() {

	$(".ac4").accordion('option', 'active', 0);

});
</script>

<script type="text/javascript"><!--

function submitChk () {
	var flg = confirm ( "この内容で発行してもよろしいですか？\n\n発行しない場合は[キャンセル]ボタンを押して下さい");
	return flg;
}

function delChk () {
    var flg = confirm ( "削除してもよろしいですか？\n\n削除しない場合は[キャンセル]ボタンを押して下さい");

    return flg;
}

--></script>

<script type="text/javascript" src="{{ asset('legacy/system/js/ajaxupload-3.5.js') }}"></script>
{{-- biyou/js/shopping_entry.js: no existe en el legacy (404), no se incluye --}}
<script type="text/javascript" src="{{ asset('legacy/system/js/jquery.maskedinput-1.2.2.js') }}"></script>
@endsection

@section('content')
<x-ui.card title="カルテ 詳細" class="max-w-3xl">
<dl class="grid grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-[10rem_1fr]">
	<dt class="font-semibold text-muted">顧客ID</dt><dd class="tnum">{{ $customer->id }}</dd>
	<dt class="font-semibold text-muted">顧客名</dt><dd>{{ $customer->name }}</dd>
	<dt class="font-semibold text-muted">店舗</dt><dd>{{ $shopName }}</dd>
	<dt class="font-semibold text-muted">受付年月日</dt><dd class="tnum">{{ $uketsukeDate }}</dd>
	<dt class="font-semibold text-muted">施術</dt><dd>{!! $karte->sejutsu_name !!}</dd>{{-- guardado con get_form2() (ya escapado) --}}
	<dt class="font-semibold text-muted">備考</dt><dd class="break-words">{!! nl2br(e($karte->comment)) !!}</dd>
</dl>
</x-ui.card>
@endsection
