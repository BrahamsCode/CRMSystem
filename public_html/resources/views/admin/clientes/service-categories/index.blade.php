{{-- Legacy: system/category1/biyou/sejutsu_cate.php (予約カテゴリー管理: 施術カテゴリー登録 + 施術カテゴリー一覧; ?cd= edita).
     Variables:
       $siteName  nombre del sitio para el <title>
       $item      ServiceCategory|null: la que se edita (?cd=)
       $items     Collection de ServiceCategory (disp_flg = '1', ORDER BY cd DESC; sin master solo su tienda)
       $shops     array cd => kaishamei (disp_flg <> 9; sin master solo la de la sesión)
       $isMaster  bool: master (selector con 全店舗) --}}
@extends('layouts.legacy')

@section('menu', 'clientes')
@section('title', '予約カテゴリー管理 - ' . $siteName)

@section('js')
<script type="text/javascript">
$(document).ready(function() {

	$(".ac4").accordion('option', 'active', 0);

});
</script>



<script type="text/javascript">

function submitChk () {
	if(document.form1.shop_cd.value == ""){
		alert("店舗を選択して下さい。");
		return false;
	}

	if(document.form1.cate_name.value == ""){
		alert("施術カテゴリー名が空白です。\n\n予約カテゴリー名をご記入下さい。");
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

@php
    // tb_shop_cd nulo = 全店舗 (-1 en el formulario)
    $selectedShop = $item ? ($item->tb_shop_cd === null ? '-1' : (string) $item->tb_shop_cd) : null;
    $fixedShop = count($shops) === 1 || ! $isMaster;
@endphp

@section('content')
<form method="post" name="form1" id="form1" action="{{ $item ? route('admin.clientes.service-categories.update', $item->cd) : route('admin.clientes.service-categories.store') }}" onsubmit="return submitChk()">
@csrf
@if ($item)
@method('PUT')
@endif
<x-ui.card title="施術カテゴリー登録" description="施術カテゴリー情報">
<div class="ui-grid">
<x-ui.field label="店舗" for="shop_cd">
@if ($fixedShop)
@php $firstShopCd = array_key_first($shops); @endphp
<p class="ui-static">{{ $shops[$firstShopCd] ?? '' }}</p>
<input type="hidden" name="shop_cd" value="{{ $firstShopCd }}">
@else
<select name="shop_cd" id="shop_cd" class="ui-select">
<option value="">▼店舗選択</option>
@foreach ($shops as $cd => $name)
<option value="{{ $cd }}" @selected($selectedShop === (string) $cd)>{{ $name }}</option>
@endforeach
<option value="-1" @selected($selectedShop === '-1')>全店舗</option>
</select>
@endif
</x-ui.field>
<x-ui.field label="施術カテゴリー名" for="cate_name">
{{-- name guardado con get_form2() (ya escapado) --}}
<input type="text" name="cate_name" id="cate_name" class="ui-input" value="{!! $item?->name !!}" />
</x-ui.field>
</div>
<x-slot:footer>
@if ($item)
<input type="hidden" name="act" id="act" value="up" />
<input type="hidden" name="cd" id="cd" value="{{ $item->cd }}" />
<x-ui.button variant="primary" type="submit" name="enter" id="revise" value="この内容で修正する" icon="check">この内容で修正する</x-ui.button>
@else
<input type="hidden" name="act" id="act" value="new" />
<x-ui.button variant="primary" type="submit" name="enter" id="reivse" value="この内容で登録する" icon="plus">この内容で登録する</x-ui.button>
@endif
</x-slot:footer>
</x-ui.card>
</form>

<x-ui.card title="施術カテゴリー一覧" :description="$items->count() > 0 ? '最新から' . $items->count() . '件の該当結果を表示しています。' : null" flush>
<x-ui.table empty="施術カテゴリーは登録されていません。">
<x-slot:head><tr><th scope="col">No</th><th scope="col">施術カテゴリー名</th><th scope="col">店舗</th><th scope="col" class="is-num">修正・削除</th></tr></x-slot:head>
@foreach ($items as $category)
@php $memCnt = $loop->iteration; @endphp
<tr>
<td class="tnum">{{ $category->cd }}</td>
<td class="font-bold">{!! $category->name !!}</td>
<td>@if ($category->tb_shop_cd === null)<x-ui.badge plain>全店舗</x-ui.badge>@else{{ $shops[$category->tb_shop_cd] ?? '' }}@endif</td>
<td class="is-num whitespace-nowrap">
<x-ui.button size="sm" variant="ghost" icon="pencil" :href="route('admin.clientes.service-categories.index', ['cd' => $category->cd])">修正</x-ui.button>
<x-ui.button size="sm" variant="ghost" icon="trash" class="text-danger" onclick="submitChk2({{ $memCnt }}); return false;">削除</x-ui.button>
<form method="post" name="form_{{ $memCnt }}" id="form_{{ $memCnt }}" class="displayNone" action="{{ route('admin.clientes.service-categories.destroy', $category->cd) }}">
@csrf
@method('DELETE')
<input type="hidden" name="delete_flg" id="delete" class="btn" value="del">
<input type="hidden" name="cd" class="btn" value="{{ $category->cd }}">
<input type="submit" name="delete" id="delete" class="btn" value="削除する">
</form>
</td>
</tr>
@endforeach
</x-ui.table>
</x-ui.card>
@endsection
