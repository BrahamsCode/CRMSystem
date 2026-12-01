{{--
    求人職種管理 (system/category6/recruit/recruit_category.php): formulario de 職種 (alta o ?cd= modificación)
    y lista paginada.

    CONTRATO DE DATOS
        $category           RecruitCategory|null  el 職種 en modificación
        $editing            bool    llegó ?cd=
        $shops              Collection<Shop>  tb_shop disp_flg <> '9' ORDER BY cd; sin マスター solo la de la sesión
        $singleShop         Shop|null  una sola tienda o sin マスター: nombre + hidden
        $showAllShopsOption bool    マスター: añade <option value="-1">全店舗</option>
        $shopNames          Collection [cd => kaishamei] para la columna 店舗 de la lista
        $pager              array   LegacyPageControl::paginate (items = RecruitCategory, kensu 20 por defecto)
        $service            RecruitCategoryService (inUse: con 求人 activos no se ofrece 削除)
        $siteName           string  (MypageServiceProvider)

    Diferencia con el legacy: la columna 店舗 salía vacía para los 職種 de una tienda (el array de nombres
    se llenaba con la clave mal escrita `cd]`); aquí muestra el nombre.
--}}
@extends('layouts.legacy')

@section('title', '職種管理 - ' . $siteName)

@section('menu', 'mypage')

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac1").accordion({ collapsible: true , active: false});
	$(".ac2").accordion({ collapsible: true , active: false});
	$(".ac3").accordion({ collapsible: true , active: false});
	$(".ac4").accordion({ collapsible: true , active: false});
	$(".ac5").accordion({ collapsible: true , active: false});
	$(".ac6").accordion({ collapsible: true , active: false});
	$(".ac7").accordion({ collapsible: true , active: false});
	$(".ac8").accordion({ collapsible: true , active: false});
	$(".ac3").accordion('option', 'active', 0);
});



function submitChk () {
	if(document.form1.shop_cd.value == ""){
		alert("店舗を選択して下さい。");
		return false;
	}

	if(document.form1.cate_name.value == ""){
		alert("職種名が空白です。\n\n職種名をご記入下さい。");
		return false;
	}

	var flg = confirm ( "この内容で登録してもよろしいですか？\n\n書き直す場合は[キャンセル]ボタンを押して下さい");
	return flg;
}


function submitChk2 (val) {
	element = eval("document.form_" + val);

	var flg = confirm ( "削除してもよろしいですか？\n\n削除しない場合は[キャンセル]ボタンを押して下さい");

	if(flg){
		element.submit();
	}
}
</script>
@endsection

@section('content')
@php
    $selectedShop = $category === null ? null : ($category->tb_shop_cd === null ? '-1' : (string) $category->tb_shop_cd);
@endphp
<div class="cnt-page">
<x-ui.page-header title="職種管理" />

<form method="post" name="form1" id="form1" class="form" action="{{ route('admin.mypage.recruit-categories.store') }}" onsubmit="return submitChk()">
@csrf
<x-ui.card title="職種登録" description="職種情報">
<div class="ui-grid">
<x-ui.field label="登録店舗" for="shop_cd" required>
@if ($singleShop !== null)
<p class="cnt-static">{{ $singleShop->kaishamei }}</p>
<input type="hidden" name="shop_cd" value="{{ $singleShop->cd }}">
@else
<select name="shop_cd" id="shop_cd" class="ui-select">
@foreach ($shops as $shop)
<option value="{{ $shop->cd }}" @if ($selectedShop === (string) $shop->cd) selected="selected"@endif>{{ $shop->kaishamei }}</option>
@endforeach
@if ($showAllShopsOption)
<option value="-1" @if ($selectedShop === '-1') selected="selected"@endif>全店舗</option>
@endif
</select>
@endif
</x-ui.field>

<x-ui.field label="職種名" for="cate_name" required>
<input type="text" name="cate_name" id="cate_name" class="ui-input" value="{{ $category?->shokushu }}" />
</x-ui.field>
</div>
<x-slot:footer>
@if ($editing)
<input type="hidden" name="act" id="act" value="up" />
<input type="hidden" name="cd" id="cd" value="{{ $category?->cd }}" />
<x-ui.button variant="primary" type="submit" name="enter" id="revise" value="この内容で修正する">この内容で修正する</x-ui.button>
@else
<input type="hidden" name="act" id="act" value="new" />
<x-ui.button variant="primary" type="submit" name="enter" id="reivse" value="この内容で登録する">この内容で登録する</x-ui.button>
@endif
</x-slot:footer>
</x-ui.card>
</form>

@if ($pager['total'] > 0)
@php
    $dispMaxKensu = min($pager['from'] + $pager['kensu'], $pager['total']);
@endphp
<x-ui.card title="職種一覧" :description="($pager['from'] + 1) . '件～' . $dispMaxKensu . '件目/' . $pager['total'] . '件中'" flush>
<p class="cnt-card-note">表示ページでは、当ページの順番で該当店舗の情報が表示され、登録・更新したものが一番上に移動します。</p>
<x-ui.table>
<x-slot:head>
  <tr>
    <th scope="col" class="is-num">No</th>
    <th scope="col">職種名</th>
    <th scope="col">店舗</th>
    <th scope="col">修正・削除</th>
  </tr>
</x-slot:head>
@foreach ($pager['items'] as $row)
@php($memCnt = $loop->iteration)
  <tr>
    <td class="is-num">{{ $row->cd }}</td>
    <td>{{ $row->shokushu }}</td>
    <td>{{ $row->tb_shop_cd === null ? '全店舗' : ($shopNames[$row->tb_shop_cd] ?? '') }}</td>
    <td>
    <div class="cnt-actions">
    	<x-ui.button size="sm" icon="pencil" :href="route('admin.mypage.recruit-categories.index', ['cd' => $row->cd, 'kensu' => $pager['kensu'], 'page' => $pager['page']])">修正</x-ui.button>
@if (! $service->inUse($row))
		<x-ui.button size="sm" variant="danger" icon="trash" :onclick="'submitChk2(' . $memCnt . '); return false;'">削除</x-ui.button>

<form method="post" name="form_{{ $memCnt }}" id="form_{{ $memCnt }}" class="displayNone" action="{{ route('admin.mypage.recruit-categories.destroy') }}">
@csrf
<input type="hidden" name="delete_flg" id="delete" class="btn" value="del">
<input type="hidden" name="cd" class="btn" value="{{ $row->cd }}">
<input type="submit" name="delete" id="delete" class="btn" value="削除する">
</form>
@endif
    </div>
    </td>
  </tr>
@endforeach
</x-ui.table>
<x-slot:footer>
<p class="cnt-muted cnt-footer-start">※掲載中の記事があるカテゴリは削除できませんのでご注意ください。</p>
</x-slot:footer>
</x-ui.card>
@else
<x-ui.card title="職種一覧"><x-ui.empty icon="inbox" title="職種は登録されていません。" /></x-ui.card>
@endif

@include('admin.mypage.partials.page-control', ['pageUrl' => route('admin.mypage.recruit-categories.index')])
</div>
@endsection
