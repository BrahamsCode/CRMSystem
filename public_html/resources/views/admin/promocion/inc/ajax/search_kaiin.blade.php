{{-- Resultado del buscador de 例外顧客 de follow/auto — legacy: system/category3/inc/ajax_search_kaiin.php. Variables: $rows
	UI moderna (paso 1): ui-table; la fila entera sigue llamando a fnc_setMember(cd). --}}
@if ($rows->isNotEmpty())
<div class="ui-table-wrap">
<table class="ui-table">
<thead>
<tr>
<th scope="col">ID</th>
<th scope="col">管理番号</th>
<th scope="col">名前</th>
<th scope="col">生年月日</th>
</tr>
</thead>
<tbody>
@foreach ($rows as $i => $row)
<tr class="cursor-pointer" onclick="fnc_setMember('{{ $row->cd }}');">
	<td>{{ $row->id }}</td>
	<td>{{ $row->kanri_id }}</td>
	<td class="font-semibold">{{ $row->name }}</td>
	<td class="whitespace-nowrap">{{ $row->kojin_birth }}</td>
</tr>
@endforeach
</tbody>
</table>
</div>
@else
<p class="py-6 text-center text-muted">データが見つかりませんでした</p>
@endif
