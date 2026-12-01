{{--
    Legacy: system/category1/karute_menu/ajax_search_kaiin.php (filas del 会員検索 de karute_new_frm.php).
    Variables: $customers (Collection<object> cd, id, name; máx. 200).
    Sin la rama de tablet (roid.popUp) del legacy: el 詳細 abre siempre la ventana emergente.
--}}
@forelse ($customers as $customer)
@php
    $detailJs = 'javascript:window.open(' . \Illuminate\Support\Js::from('/system/category1/inc/customer_detail.php?kaiin_cd=' . $customer->cd . '&wintype=no_headers') . ", 'mywindow1', 'width=970, height=550, menubar=no, toolbar=no, scrollbars=yes');";
@endphp
<tr id="kaiinData_{{ $customer->cd }}">
	<td>【&nbsp;ID：&nbsp;{{ $customer->id }}&nbsp;】</td>
	<td>{{ $customer->name }}</td>
	<td>
	<x-ui.button size="sm" variant="primary" class="addKaiin" :id="'kaiin_' . $customer->cd" value="　選択　">選択</x-ui.button>
	<x-ui.button size="sm" :onclick="$detailJs" value="　詳細　">詳細</x-ui.button>
	</td>
</tr>
@empty
<tr><td class="noData">データが見つかりませんでした。</td></tr>
@endforelse
