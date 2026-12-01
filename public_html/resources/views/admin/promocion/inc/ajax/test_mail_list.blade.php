{{-- テストメール送信先の選択 (inc/ajax_testMailList.php). Variables: $addresses, $selected (cds)
	UI moderna (paso 1): ui-table; se conservan input.testMail (setCds), #testMail_kettei y #testMailMsg (testMail.js). --}}
@if ($addresses->isNotEmpty())
<div class="ui-table-wrap" style="max-height:360px;overflow:auto;">
<table class="ui-table">
<thead>
<tr>
<th scope="col">送信</th>
<th scope="col">名前</th>
<th scope="col">メールアドレス</th>
</tr>
</thead>
<tbody>
@foreach ($addresses as $row => $address)
<tr>
	<td><input type="checkbox" name="testMail[{{ $address->cd }}]" class="testMail" value="{{ $address->cd }}" @checked(in_array((int) $address->cd, $selected, true)) onclick="setCds(this)"></td>
	<td>{{ $address->name }}</td>
	<td class="break-all">{{ $address->email }}</td>
</tr>
@endforeach
</tbody>
</table>
</div>
<div class="mt-3 text-center">
<x-ui.button variant="primary" id="testMail_kettei" name="testMail_kettei" value="　テストメールを送信する　" icon="mail" onclick="testMailKettei()">テストメールを送信する</x-ui.button>
</div>
<div id="testMailMsg" class="mt-2 text-center font-bold text-danger">
</div>
@else
<p class="py-6 text-center text-muted">データが見つかりませんでした</p>
@endif
