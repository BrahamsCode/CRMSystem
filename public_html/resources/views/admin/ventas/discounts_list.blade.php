{{--
    Legacy: system/category1/karute_menu/ajax_karute_waribiki_list.php (lista que carga karute_waribiki.php por AJAX).
    Variables:
      $items     Collection<Discount>     割引 activas de la tienda (orden rank, cd)
      $shopCd    int                      tienda
      $isMaster  bool                     master: añade ?shop= al enlace 編集
    UI moderna (S4 en préstamo de S2): x-ui.table; mismos onclick (submitChk2, statusControl ▲▼) y form_<cd>.
--}}
@php
    $typeDisplay = ['', '％', '円'];
    $buaiFlgDisplay = ['', '割引額を歩合に含む', '割引額を歩合に含まない'];
    $canUpdate = Gate::allows('ventas.update');
    $canDelete = Gate::allows('ventas.delete');
@endphp
@if ($items->isNotEmpty())
<x-ui.table>
<x-slot:head><tr>
<th scope="col">名称</th>
<th scope="col" class="is-num">割引額</th>
<th scope="col">歩合適用</th>
@if ($canUpdate)<th scope="col" class="w-24 text-center">編集</th>@endif
@if ($canDelete)<th scope="col" class="w-24 text-center">削除</th>@endif
@if ($canUpdate)<th scope="col" class="w-16 text-center">順番</th>@endif
</tr></x-slot:head>
@foreach ($items as $row)
@php $editUrl = route('admin.ventas.discounts.index', $isMaster ? ['cd' => $row->cd, 'shop' => $shopCd] : ['cd' => $row->cd]); @endphp
<tr>
<td class="min-w-32">{{ $row->name }}</td>
<td class="is-num tnum whitespace-nowrap">{{ number_format((float) $row->value) }}{{ $typeDisplay[(int) $row->type] ?? '' }}</td>
<td class="whitespace-nowrap">{{ $buaiFlgDisplay[(int) $row->buai_flg] ?? '' }}</td>
@if ($canUpdate)<td class="text-center"><x-ui.button size="sm" icon="pencil" :href="$editUrl">編集</x-ui.button></td>@endif
@if ($canDelete)<td class="text-center"><x-ui.button size="sm" variant="danger" icon="trash" :onclick="'submitChk2(' . $row->cd . '); return false;'">削除</x-ui.button></td>@endif
@if ($canUpdate)<td class="text-center">
<div class="inline-flex flex-col">
<button type="button" class="ui-btn ui-btn--ghost ui-btn--sm ui-btn--icon" aria-label="上へ" onclick="statusControl('{{ $shopCd }}', 'rankup', '{{ $row->cd }}', '{{ $row->rank }}')">▲</button>
<button type="button" class="ui-btn ui-btn--ghost ui-btn--sm ui-btn--icon" aria-label="下へ" onclick="statusControl('{{ $shopCd }}', 'rankdown', '{{ $row->cd }}', '{{ $row->rank }}')">▼</button>
</div>
@endif
{{-- El legacy pone el formulario de borrado dentro de la celda 順番; aquí va siempre que se pueda borrar --}}
@if ($canDelete)
<form method="post" name="form_{{ $row->cd }}" id="form_{{ $row->cd }}" class="hidden" action="{{ route('admin.ventas.discounts.destroy', $row->cd) }}">
@csrf
<input type="hidden" name="act" value="del">
<input type="hidden" name="cd" value="{{ $row->cd }}">
<input type="hidden" name="rank" value="{{ $row->rank }}">
<input type="hidden" name="tb_shop_cd" value="{{ $row->tb_shop_cd }}">
</form>
@endif
@if ($canUpdate)
</td>@endif
</tr>
@endforeach
</x-ui.table>

@else
<x-ui.empty title="データがありません。" />
@endif
