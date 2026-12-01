{{--
	ajax_oshirase_coupon.php sin stamp_count: avisos configurados de la tienda. Variables: $rows, $coupons (cd => título)
	El legacy imprimía naiyou y títulos sin escapar; aquí se escapan (nl2br sobre el texto escapado).
	UI moderna (paso 1): ui-table y x-ui.badge; mismo enlace selectStampCount(n).
--}}
<div class="ui-table-wrap">
<table class="ui-table">
<thead>
	<tr>
	<th scope="col">スタンプ数</th>
	<th scope="col">メール内容</th>
	<th scope="col">紹介クーポン</th>
	<th scope="col"><span class="sr-only">適用</span></th>
	</tr>
</thead>
<tbody>
@foreach ($rows as $row)
	<tr>
	<td><a href="javascript:selectStampCount({{ (int) $row->stamp_count }});" class="font-bold text-accent-fg underline">{{ $row->stamp_count }}</a></td>
	<td><div class="sampleDecoView">{!! nl2br(e($row->naiyou)) !!}</div></td>
	<td class="align-top">
	@foreach (explode(',', (string) $row->tb_mycoupon_master_cd) as $couponCd)
	【ID：{{ $couponCd }}】&nbsp;{{ $coupons[$couponCd] ?? '' }}<br/>
	@endforeach
	</td>
	<td>
	@if ((string) $row->hyouji_flg === '1')
	<x-ui.badge variant="success">適用中</x-ui.badge>
	@else
	<x-ui.badge variant="danger">非適用</x-ui.badge>
	@endif
	</td>
	</tr>
@endforeach
</tbody>
</table>
</div>
