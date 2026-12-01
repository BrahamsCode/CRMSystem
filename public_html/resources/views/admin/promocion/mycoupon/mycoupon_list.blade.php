{{--
	クーポン一覧 — legacy: system/category3/mycoupon/mycoupon_list.php
	Variables: $coupons (paginador), $shops, $shopCd, $kubun, $kubunOptions, $kubunLabels, $perPage, $isMaster, $staffShopCd,
	  $canEditAny (kengen 1009/3), $shopNames
	UI moderna (paso 1): x-ui.card/table/pager; se conservan form_search (kensuSet), form1, update_hyouji_flg y #kensu_act.
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', 'クーポン 一覧' . ' - ' . $siteName)

@php
	$query = ['shop_cd' => $shopCd, 'coupon_kubun' => $kubun];
	$pageLink = fn (int $p) => route('admin.promocion.coupons.index', array_merge($query, ['kensu' => $perPage, 'page' => $p]));
	$limitLabel = function ($c) {
		$limit = (string) $c->limit_flg === '5' && is_numeric($c->time_limit) ? date('Y/m/d', (int) $c->time_limit) : $c->time_limit;
		return ['', '発行から1週間', '発行から1ヶ月', '発行から3ヶ月', '発行から' . $limit . '日間', '指定日付：' . $limit . 'まで'][(int) $c->limit_flg] ?? '';
	};
@endphp

@section('css')
@include('admin.promocion.mycoupon._estilos')
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac7").accordion('option', 'active', 0);
	window.scroll(0,0);
});

function kensuSet(parts){
	document.form_search.kensu.value = parts.value;
	document.form_search.submit();
}
</script>
@endsection

@section('content')
<form method="post" name="form_search" id="form_search" class="displayNone" action="{{ route('admin.promocion.coupons.index') }}">
@csrf
<input type="hidden" name="kensu" id="kensu" value="{{ $perPage }}" />
<input type="hidden" name="page" id="page" value="{{ $coupons->currentPage() }}" />
<input type="hidden" name="shop_cd" id="shop_cd" value="{{ $shopCd }}" />
<input type="hidden" name="coupon_kubun" value="{{ $kubun }}" />
</form>

<x-ui.card title="クーポン 抽出">
<form method="post" name="form1" id="form1" class="form flex flex-wrap items-end gap-3" action="{{ route('admin.promocion.coupons.index') }}">
@csrf
<input type="hidden" name="kensu" value="{{ $perPage }}" />
@if ($isMaster)
<x-ui.field label="店舗" for="cp_shop_cd" :class="'mb-0 min-w-[200px] flex-1' . ($shops->count() < 2 ? ' displayNone' : '')">
<select name="shop_cd" id="cp_shop_cd" class="ui-select">
<option value="-1">全店舗</option>
@foreach ($shops as $shop)
<option value="{{ $shop->cd }}" @selected((string) $shopCd === (string) $shop->cd)>{{ $shop->kaishamei }}</option>
@endforeach
</select>
</x-ui.field>
@else
<x-ui.field label="店舗" class="mb-0 min-w-[200px] flex-1"><p class="py-2 font-semibold">{{ $shops->first()?->kaishamei }}</p></x-ui.field>
<input type="hidden" name="shop_cd" value="{{ $shops->first()?->cd }}">
@endif
<x-ui.field label="使用区分" for="coupon_kubun" class="mb-0 min-w-[160px]">
	<select name="coupon_kubun" id="coupon_kubun" class="ui-select">
	@foreach ($kubunOptions as $value => $label)
	<option value="{{ $value }}" @selected((string) $kubun === (string) $value)>{{ $label }}</option>
	@endforeach
	</select>
</x-ui.field>
<x-ui.button variant="primary" type="submit" name="submit" value="表示" icon="search">表示</x-ui.button>
</form>
</x-ui.card>

@if ($coupons->total() > 0)
<x-ui.card title="クーポン 一覧" :description="$coupons->total() . '件の該当結果がありました。'" flush>
<x-slot:actions>
<label for="kensu_act" class="text-[13px] text-muted">表示件数</label>
<select name="kensu_act" id="kensu_act" class="selectBox ui-select w-auto" onchange="kensuSet(this)">
@foreach ([10, 20, 30, 50, 100] as $n)
<option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}件</option>
@endforeach
</select>
</x-slot:actions>

<form name="update_hyouji_flg" method="post" action="{{ route('admin.promocion.coupons.index') }}">
@csrf
<x-ui.table>
<x-slot:head>
	<tr>
		<th scope="col">ID</th>
		<th scope="col">有効期限</th>
@if ($isMaster)
		<th scope="col">店舗</th>
@endif
		<th scope="col">使用区分</th>
		<th scope="col">タイトル</th>
		<th scope="col">内容</th>
		<th scope="col">表示</th>
		<th scope="col"><span class="sr-only">詳細</span></th>
	</tr>
</x-slot:head>
@foreach ($coupons as $row => $coupon)
@php $shopCell = (string) $coupon->tb_shop_cd === '-1' ? '全店舗' : ($shopNames[$coupon->tb_shop_cd] ?? ''); @endphp
<tr>
<td class="text-muted">{{ $coupon->cd }}</td>
<td class="whitespace-nowrap">{{ $limitLabel($coupon) }}</td>
@if ($isMaster)
<td class="max-w-[14em]"><span class="cp-clamp" title="{{ $shopCell }}">{{ $shopCell }}</span></td>
@endif
		<td>{{ $kubunLabels[(int) ($coupon->coupon_kubun ?: 0)] ?? '' }}</td>
		<td class="font-semibold">{{ $coupon->title }}@if ((string) $coupon->hyouji_flg === '1') <x-ui.badge variant="success">(発行中)</x-ui.badge>@endif</td>
		<td><textarea name="naiyou" class="ui-textarea cp-text" rows="3" readonly="readonly" aria-label="内容">{{ $coupon->comment }}</textarea></td>
		<td>
@if (($canEditAny && (string) $coupon->tb_shop_cd === (string) $staffShopCd) || $isMaster)
		<input type="checkbox" name="hyouji_flg_array[{{ $coupon->cd }}]" aria-label="表示" @checked((string) $coupon->hyouji_flg === '1') />
		<input type="hidden" name="update_cd[]" value="{{ $coupon->cd }}" />
@endif
		</td>
		<td><x-ui.button size="sm" :href="route('admin.promocion.coupons.show', array_merge($query, ['cd' => $coupon->cd, 'page' => $coupons->currentPage()]))">詳細</x-ui.button></td>
	</tr>
@endforeach
</x-ui.table>
<div class="flex justify-end border-t border-line px-5 py-3">
<x-ui.button size="sm" type="submit" value="表示情報を更新" icon="check">表示情報を更新</x-ui.button>
</div>
<input type="hidden" name="kensu" value="{{ $perPage }}" />
<input type="hidden" name="page" value="{{ $coupons->currentPage() }}" />
<input type="hidden" name="shop_cd" value="{{ $shopCd }}" />
<input type="hidden" name="coupon_kubun" value="{{ $kubun }}" />
<input type="hidden" name="update_hyouji_flg" id="update_hyouji_flg" value="update" />
</form>
@if ($coupons->lastPage() > 1)
<x-slot:footer><x-ui.pager :page="$coupons->currentPage()" :last="$coupons->lastPage()" :url="$pageLink" class="m-0" /></x-slot:footer>
@endif
</x-ui.card>
@else
<x-ui.card title="クーポン 一覧"><x-ui.empty icon="receipt" title="クーポンデータはありません。" /></x-ui.card>
@endif
@endsection
