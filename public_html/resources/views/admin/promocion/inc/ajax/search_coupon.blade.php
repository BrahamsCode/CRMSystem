{{-- クーポン選択 (inc/ajax_search_coupon.php). Variables: $coupons
	UI moderna (paso 1): ui-table; la fila entera sigue llamando a setCoupon(cd, texto). --}}
@if ($coupons->isNotEmpty())
<div class="ui-table-wrap">
<table class="ui-table">
<thead>
<tr>
<th scope="col">CD</th>
<th scope="col">タイトル</th>
<th scope="col">内容</th>
</tr>
</thead>
<tbody>
@foreach ($coupons as $row => $coupon)
@php
	$title = mb_strwidth((string) $coupon->title) > 70 ? mb_strimwidth((string) $coupon->title, 0, 70, '...') : (string) $coupon->title;
	$comment = mb_strwidth((string) $coupon->comment) > 70 ? mb_strimwidth((string) $coupon->comment, 0, 70, '...') : (string) $coupon->comment;
	$label = '【' . $title . '   ／   ' . preg_replace("/\r|\n/", '', $comment) . '】(' . $coupon->cd . ')   ';
@endphp
<tr class="cursor-pointer" onclick="setCoupon({{ (int) $coupon->cd }}, {{ \Illuminate\Support\Js::from($label) }});">
<td class="text-muted">{{ $coupon->cd }}</td>
<td class="font-semibold">{{ $title }}</td>
<td>{{ $comment }}</td>
</tr>
@endforeach
</tbody>
</table>
</div>
@else
<p class="py-6 text-center text-muted">データが見つかりませんでした</p>
@endif
