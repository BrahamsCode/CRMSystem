{{-- Legacy: system/category1/inc/detail_tab6.php (pestaña マイクーポン).
     Variables:
       $customer     modelo tb_customer
       $couponUsed   bool: request('used') == 'true' → lista de usados (tb_mycoupon_used); si no, vigentes (tb_mycoupon)
       $couponList   LengthAwarePaginator (kensu fijo 10) de tb_mycoupon[_used] JOIN tb_mycoupon_master:
                     cd, tb_shop_cd, shop_name ('全店舗' si tb_shop_cd = -1; si no tb_shop.kaishamei), title, comment,
                     time_limit (epoch, vigentes) / used_date (epoch, usados)
       $isMaster     bool: $_SESSION['rank'] == 'master'
     El legacy borraba la マイクーポン desde el propio template (GET ?coupon_cd=). Aquí deleteMyCoupon() envía un POST
     con @csrf a admin.clientes.coupons.destroy, que vuelve a esta pestaña. --}}
@use('App\Services\Customers\LegacyPlain')
@php
    $baseParams = ['tab' => request('tab'), 'kaiin_cd' => $customer->cd];
    if ($couponUsed) {
        // 表示用
        $listTitle = '使用済';
        $storeColumnTitle = '使用店舗';
        $limitColumnTitle = '使用日時';
        // アンカー用
        $anchorLabel = '未使用';
        $anchorParams = $baseParams;
        $pageParams = $baseParams + ['used' => request('used')];
    } else {
        $listTitle = '未使用';
        $storeColumnTitle = '発行店舗';
        $limitColumnTitle = '有効期限';
        $anchorLabel = '使用済';
        $anchorParams = ['used' => 'true'] + $baseParams;
        $pageParams = $baseParams;
    }
    $epochDisp = fn ($v, $format) => is_numeric($v) && $v > 0
        ? \Illuminate\Support\Carbon::createFromTimestamp($v, 'Asia/Tokyo')->format($format)
        : '';
@endphp
<!--マイクーポンtable start-->
<div class="space-y-4">

<script type="text/javascript">

// 2012.12.10【大野】マイクーポン削除機能を実装
function deleteMyCoupon( cd ) {

	if (cd == '') return false;

	jConfirm('このクーポンをマイクーポンから削除します。\n削除してよろしいですか？','削除確認',function(ret){

		if (ret) {
			document.delete_mycoupon_form.coupon_cd.value = cd;
			document.delete_mycoupon_form.submit();
		}

	});

}

</script>

<form method="post" class="displayNone" name="delete_mycoupon_form" id="delete_mycoupon_form" action="{{ route('admin.clientes.coupons.destroy', $customer->cd) }}">
	@csrf
	@method('DELETE')
	@if (request('wintype') === 'no_headers')<input type="hidden" name="wintype" value="no_headers" />@endif
	<input type="hidden" name="tab" value="{{ request('tab') }}" />
	<input type="hidden" name="kaiin_cd" value="{{ $customer->cd }}" />
	<input type="hidden" name="coupon_cd" value="" />
</form>

	<p class="text-right"><a href="{{ route('admin.clientes.show', array_merge([$customer->cd], $anchorParams)) }}" class="font-medium text-accent-fg underline">{{ $anchorLabel }}クーポン</a></p>
	<x-ui.card :title="$listTitle . 'クーポン一覧'" flush>
@if ($couponList->total() > 0)
		<x-ui.table>
			<x-slot:head><tr>
			@if ($isMaster ?? false)
				<th scope="col">{{ $storeColumnTitle }}</th>
			@endif
				<th scope="col">{{ $limitColumnTitle }}</th>
				<th scope="col">タイトル</th>
				<th scope="col">内容</th>
				@if (! $couponUsed)
				<th scope="col"><span class="sr-only">削除</span></th>
				@endif
			</tr></x-slot:head>
	@foreach ($couponList as $mycoupon)
			<tr>
			@if ($isMaster ?? false)
				<td>{{ LegacyPlain::text($mycoupon->shop_name) }}</td>
			@endif
				<td class="tnum whitespace-nowrap">{{ $couponUsed ? $epochDisp($mycoupon->used_date, 'Y/m/d H:i') : $epochDisp($mycoupon->time_limit, 'Y/m/d') }}</td>
				<td>{{ $mycoupon->title }}</td>
				<td>{{ $mycoupon->comment }}</td>
				@if (! $couponUsed)
				<td class="text-right"><x-ui.button size="sm" variant="danger" :onclick="'deleteMyCoupon(' . \Illuminate\Support\Js::from((string) $mycoupon->cd) . ')'" value="削除">削除</x-ui.button></td>
				@endif
			</tr>
	@endforeach
		</x-ui.table>
	@if ($couponList->lastPage() > 1)
	<x-slot:footer>
	@include('admin.clientes.partials.page-control', ['paginator' => $couponList, 'params' => $pageParams])
	</x-slot:footer>
	@endif
@else
	<x-ui.empty icon="inbox" :title="'現在' . $listTitle . 'クーポンがありません。'" />
@endif
	</x-ui.card>

</div>
<!--マイクーポンtable end-->
