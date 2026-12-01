{{--
	マイクーポン 使用数ランキング — legacy: system/category3/mycoupon/mycoupon_ranking.php
	Variables: $rows (top 20), $mailCounts [cd => envíos], $shops, $shopNames, $shop, $kubun, $kubunOptions
	UI moderna (paso 1): x-ui.card/table; filtros en las acciones de la tarjeta; insignias rank1–3 con tokens.
	El legacy fallaba (pg_query(['connect'])) al mostrar un cupón de メルマガ配信用; aquí se muestra el conteo.
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', 'マイクーポン 使用数ランキング' . ' - ' . $siteName)

@section('css')
@include('admin.promocion.mycoupon._estilos')
<style>
.rank1, .rank2, .rank3, .rankOther { display: inline-flex; min-width: 3.6em; justify-content: center; padding: 2px 8px; border: 1px solid var(--crm-line-strong); border-radius: 999px; font-weight: 700; color: var(--crm-muted); }
.rank1 { border-color: var(--crm-accent); background: var(--crm-accent); color: var(--crm-on-accent); font-size: 1.15em; }
.rank2 { border-color: var(--crm-accent); background: var(--crm-accent-soft); color: var(--crm-accent-soft-fg); font-size: 1.08em; }
.rank3 { border-color: var(--crm-accent); color: var(--crm-accent-soft-fg); }
</style>
@endsection

@section('js')
<script type="text/javascript">
function changeShopSelect(val){
	$("#shopSelectForm").submit();
}
$(document).ready(function() {
	$(".ac7").accordion('option', 'active', 0);
});
</script>
@endsection

@section('content')
<x-ui.card title="マイクーポン 使用数ランキング" flush>
<x-slot:actions>
<form action="{{ route('admin.promocion.coupons.ranking') }}" method="get" name="shopSelectForm" id="shopSelectForm" class="flex flex-wrap gap-2">
<select name="shop" class="ui-select w-auto max-w-[16em]" onchange="changeShopSelect(this.value)" aria-label="店舗">
<option value="">全店舗</option>
@foreach ($shops as $s)
<option value="{{ $s->cd }}" @selected($shop === (string) $s->cd)>{{ $s->kaishamei }}</option>
@endforeach
</select>
<select name="coupon_kubun" id="coupon_kubun" class="ui-select w-auto" onchange="changeShopSelect(this.value)" aria-label="使用区分">
<option value="">全て</option>
@foreach ($kubunOptions as $value => $label)
<option value="{{ $value }}" @selected($kubun === (string) $value)>{{ $label }}</option>
@endforeach
</select>
</form>
</x-slot:actions>

@if ($rows->isNotEmpty())
<x-ui.table>
<x-slot:head>
	<tr>
	<th scope="col">順位</th>
	<th scope="col" class="is-num">使用回数</th>
	<th scope="col">発行店舗</th>
	<th scope="col">使用区分</th>
	<th scope="col">タイトル / 内容</th>
	</tr>
</x-slot:head>
@foreach ($rows as $i => $row)
@php $shopCell = (string) $row->tb_shop_cd === '-1' ? '全店舗' : ($shopNames[$row->tb_shop_cd] ?? ''); @endphp
	<tr>
	<td><span class="{{ ['rank1', 'rank2', 'rank3'][$i] ?? 'rankOther' }}">{{ $i + 1 }}位</span></td>
	<td class="is-num whitespace-nowrap">{{ $row->cnt }}回</td>
	<td class="max-w-[14em]"><span class="cp-clamp" title="{{ $shopCell }}">{{ $shopCell }}</span></td>
	<td>{{ \App\Http\Controllers\Admin\Promotions\CouponStatsController::RANKING_KUBUN[(string) $row->coupon_kubun] ?? '' }}@if ((string) $row->coupon_kubun === '')<br /><small class="text-muted">(クーポンメルマガ配信回数：{{ (int) ($mailCounts[$row->cd] ?? 0) }}回)</small>@endif</td>
	<td class="min-w-[14em]">
	<strong><a href="{{ route('admin.promocion.coupons.show', ['func' => 'ranking', 'cd' => $row->cd, 'shop' => $shop, 'coupon_kubun' => $kubun]) }}" class="text-accent-fg underline">{{ $row->title }}</a></strong><br />
	<span class="text-[13px] text-muted">{{ $row->comment }}</span>
	</td>
	</tr>
@endforeach
</x-ui.table>
@else
<x-ui.empty icon="receipt" title="マイクーポンデータはありません。" />
@endif
</x-ui.card>
@endsection
