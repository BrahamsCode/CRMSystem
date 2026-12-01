{{-- Lista de direcciones de prueba que carga test_mail_address por AJAX — legacy: system/category3/mail_mag/ajax_test_mail_address_new.php
	UI moderna (paso 1): ui-table; mismas llamadas statusControl, submitChk2 y formularios form_{cd}. --}}
@if ($addresses->isNotEmpty())
<div class="ui-table-wrap">
<table class="ui-table">
<thead>
<tr>
<th scope="col">名前</th>
<th scope="col">メールアドレス</th>
<th scope="col">編集</th>
<th scope="col">削除</th>
<th scope="col">順番</th>
</tr>
</thead>
<tbody>
@foreach ($addresses as $address)
@php
	$editUrl = route('admin.promocion.test-addresses.index', array_filter(['cd' => $address->cd, 'shop' => $isMaster ? $shopCd : null]));
@endphp
<tr>
<td class="font-semibold">{{ $address->name }}</td>
<td class="[overflow-wrap:anywhere]">{{ $address->email }}</td>
<td><x-ui.button size="sm" value="編集" icon="pencil" onclick="location.href='{{ $editUrl }}';">編集</x-ui.button></td>
<td><x-ui.button size="sm" variant="danger" value="削除" onclick="submitChk2({{ $address->cd }}); return false;">削除</x-ui.button></td>
<td>
<div class="tpl-rank">
<button type="button" aria-label="上へ" onclick="statusControl('{{ $shopCd }}', 'rankup', '{{ $address->cd }}', '{{ $address->rank }}')">▲</button>
<button type="button" aria-label="下へ" onclick="statusControl('{{ $shopCd }}', 'rankdown', '{{ $address->cd }}', '{{ $address->rank }}')">▼</button>
</div>

<form method="post" name="form_{{ $address->cd }}" id="form_{{ $address->cd }}" class="displayNone" action="{{ route('legacy.promocion.mail_mag.test_mail_address_register') }}">
@csrf
<input type="hidden" name="act" class="btn" value="del">
<input type="hidden" name="cd" class="btn" value="{{ $address->cd }}">
<input type="hidden" name="rank" class="btn" value="{{ $address->rank }}">
<input type="hidden" name="tb_shop_cd" class="btn" value="{{ $address->tb_shop_cd }}">
</form>

</td>
</tr>
@endforeach
</tbody>
</table>
</div>
@else
<x-ui.empty icon="inbox" title="データがありません。" />
@endif
