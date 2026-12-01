{{--
    Resultado del 会員検索 de カード管理 (legacy: system/category7/felica/ajax_search_kaiin.php), dentro de #result
    del x-ui.modal «kaiin-search».
      $members  Collection<Customer>|null  socios 本登録 de la tienda (máx. 200), con kaishamei; null sin tienda
    Al hacer clic llama a setMember(cd, '【id】  name') de cards.blade.php (texto pasado con Js::from).
--}}
@php($max = $members?->count())
<p class="cnt-hits"><strong>{{ $max }}件</strong>ヒット（MAX200件まで）</p>

@if ($max)
<div class="ui-table-wrap">
<table class="ui-table cnt-pick">
<thead>
<tr>
<th scope="col">ID</th>
<th scope="col">店舗</th>
<th scope="col">名前</th>
<th scope="col">生年月日</th>
</tr>
</thead>
<tbody>
@foreach ($members as $member)
<tr tabindex="0" onclick="setMember({{ (int) $member->cd }}, {{ \Illuminate\Support\Js::from('【' . $member->id . '】  ' . $member->name) }});" onkeydown="if (event.key === 'Enter') this.click();">
<td>{{ $member->id }}</td>
<td>{{ $member->kaishamei }}</td>
<td>{{ $member->name }}</td>
<td>{{ $member->kojin_birth }}</td>
</tr>
@endforeach
</tbody>
</table>
</div>
@else
<x-ui.empty icon="search" title="データが見つかりませんでした" />
@endif
