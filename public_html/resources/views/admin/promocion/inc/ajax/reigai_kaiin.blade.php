{{-- 例外顧客の選択 (inc/ajax_reigai_kaiin.php). Variables: $rows, $page, $maxPage, $total, $excluded (cds)
	UI moderna (paso 1): ui-table y x-ui.pager (enlaces javascript:fnc_SetKaiinReigaiDialog, como el legacy); se conservan
	input.reigai_kaiin (fnc_SetCds) y #reigai_kaiin_kettei. --}}
@if ($rows->isNotEmpty())
<div class="ui-table-wrap">
<table class="ui-table">
<thead>
<tr>
<th scope="col">送信</th>
<th scope="col">会員番号</th>
<th scope="col">名前</th>
<th scope="col">メールアドレス</th>
</tr>
</thead>
<tbody>
@foreach ($rows as $row => $customer)
<tr>
	<td><input type="checkbox" name="reigai_kaiin[{{ $customer->cd }}]" class="reigai_kaiin" value="{{ $customer->cd }}" @checked(! in_array((int) $customer->cd, $excluded, true)) onclick="fnc_SetCds(this)"></td>
	<td>{{ $customer->id }}</td>
	<td>{{ $customer->name }}</td>
	<td class="break-all">{{ $customer->email1 }}</td>
</tr>
@endforeach
</tbody>
</table>
</div>
<x-ui.pager :page="(int) $page" :last="(int) $maxPage" :url="fn ($p) => 'javascript:fnc_SetKaiinReigaiDialog(' . $p . ', reigai_kaiin_cds);'" class="my-3" />
<div class="mt-3 text-center">
<x-ui.button variant="primary" id="reigai_kaiin_kettei" name="reigai_kaiin_kettei" value="決定" onclick="fnc_setKaiinKettei()">決定</x-ui.button>
<p class="mt-2 text-[13px] font-bold text-danger">※決定ボタンを押さないと反映されません</p>
</div>
@else
<p class="py-6 text-center text-muted">データが見つかりませんでした</p>
@endif
