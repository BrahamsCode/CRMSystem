{{-- Legacy: system/category3/reservation/category_entry.php (予約カテゴリー登録 y 一覧; ?cd= para modificar).
     Variables:
       $editing       ?SimpleReservationCategory la que se modifica (reserve_cate_name con entidades HTML: {!! !!})
       $selectedShop  ?string tienda de la categoría ('-1' = 全店舗)
       $isMaster      bool
       $shops         Collection tiendas del selector (cd, kaishamei): todas (master) o la de la sesión
       $shopNames     [cd => kaishamei] para la columna 店舗 de la lista
       $categories    Collection categorías activas (todas o las de la tienda de la sesión), ORDER BY cd DESC
       $siteName      nombre del sitio
     UI moderna (S4 en préstamo de S2): x-ui.card/field/table/empty; mismos names e ids (form1, shop_cd, #cate_name, form_N, submitChk/submitChk2). --}}
@use('App\Services\Customers\LegacyPlain')
@extends('layouts.legacy')

@section('menu', 'promocion')
@section('title', '予約カテゴリー管理 - ' . $siteName)

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac5").accordion({ collapsible: true , active: false});
	$(".ac5").accordion('option', 'active', 0);
	window.scroll(0,0);
});
</script>



<script type="text/javascript">

function submitChk () {
	if(document.form1.shop_cd.value == ""){
		alert("店舗を選択して下さい。");
		return false;
	}

	if(document.form1.cate_name.value == ""){
		alert("予約カテゴリー名が空白です。\n\n予約カテゴリー名をご記入下さい。");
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
<form method="post" name="form1" id="form1" class="form" action="{{ route('admin.reservas.simple-categories.store') }}" onsubmit="return submitChk()">
@csrf
<x-ui.card title="予約カテゴリー登録" description="予約カテゴリー情報" class="max-w-3xl">
<x-ui.field label="店舗" for="shop_cd">
@if ($shops->count() == 1 || ! $isMaster)
<p class="py-2">{{ LegacyPlain::text($shops->first()?->kaishamei) }}</p>
<input type="hidden" name="shop_cd" value="{{ $shops->first()?->cd }}">
@else
<select name="shop_cd" id="shop_cd" class="ui-select">
<option value="">▼店舗選択</option>
@foreach ($shops as $shop)
<option value="{{ $shop->cd }}" @selected($selectedShop === (string) $shop->cd)>{{ LegacyPlain::text($shop->kaishamei) }}</option>
@endforeach
<option value="-1" @selected($selectedShop === '-1')>全店舗</option>
</select>
@endif
</x-ui.field>

<x-ui.field label="予約カテゴリー名" for="cate_name">
{{-- reserve_cate_name se guarda con get_form2 (entidades): sin escapar, como el legacy --}}
<input type="text" name="cate_name" id="cate_name" class="ui-input" value="{!! $editing?->reserve_cate_name !!}" />
</x-ui.field>

<x-slot:footer>
@if ($editing)
<input type="hidden" name="act" id="act" value="up" />
<input type="hidden" name="cd" id="cd" value="{{ $editing->cd }}" />
<x-ui.button variant="primary" type="submit" name="enter" id="revise" value="この内容で修正する">この内容で修正する</x-ui.button>
@else
<input type="hidden" name="act" id="act" value="new" />
<x-ui.button variant="primary" type="submit" name="enter" id="reivse" value="この内容で登録する">この内容で登録する</x-ui.button>
@endif
</x-slot:footer>
</x-ui.card>
</form>

@if ($categories->isNotEmpty())
<x-ui.card title="予約カテゴリー一覧" :description="'最新から' . $categories->count() . '件の該当結果を表示しています。'" flush>
<x-ui.table>
<x-slot:head><tr>
	<th scope="col">No</th>
	<th scope="col">予約カテゴリー名</th>
	<th scope="col">店舗</th>
	<th scope="col" class="text-center">修正・削除</th>
</tr></x-slot:head>
@foreach ($categories as $category)
@php $memCnt = $loop->iteration; @endphp
<tr>
	<td class="tnum">{{ $category->cd }}</td>
	<td>{!! $category->reserve_cate_name !!}</td>
	<td>{{ LegacyPlain::text($category->tb_shop_cd === null ? '全店舗' : ($shopNames[$category->tb_shop_cd] ?? '')) }}</td>
	<td class="text-center whitespace-nowrap">
		<div class="inline-flex items-center gap-2">
		<x-ui.button size="sm" icon="pencil" :href="route('admin.reservas.simple-categories.index', ['cd' => $category->cd])">修正</x-ui.button>
		<x-ui.button size="sm" variant="danger" icon="trash" :onclick="'submitChk2(' . $memCnt . '); return false;'">削除</x-ui.button>
		</div>
<form method="post" name="form_{{ $memCnt }}" id="form_{{ $memCnt }}" class="hidden" action="{{ route('admin.reservas.simple-categories.destroy', $category->cd) }}">
@csrf
<input type="hidden" name="delete_flg" id="delete" value="del">
<input type="hidden" name="cd" value="{{ $category->cd }}">
</form></td>
</tr>
@endforeach
</x-ui.table>
</x-ui.card>
@else
<x-ui.card title="予約カテゴリー一覧"><x-ui.empty title="予約カテゴリーは登録されていません。" /></x-ui.card>
@endif
@endsection
