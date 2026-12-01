{{--
    Legacy: system/category9/yoyaku/ajax_search_kaiin.php (respuesta HTML que search_kaiin.js / related_customer.php meten en #result).
    Variables:
      $total         int         socios que cumplen la búsqueda
      $members       Collection  hasta 200 filas (20 en iPad) de tb_customer (cd, id, kanri_id, name, name_kana)
      $btnFontColor  string      color del botón 確定 ('' en la UI v2, '#116699 !important' en la v1)
    El legacy imprimía los textos sin escapar; aquí se escapan (también dentro del onclick).
--}}
@if (count($members))
<p class="mb-2 text-sm text-muted tnum">{{ $total }}件中/{{ count($members) }}件表示</p>
<x-ui.table>
<x-slot:head><tr>
<th scope="col">ID</th>
<th scope="col">管理番号</th>
<th scope="col">名前</th>
<th scope="col"><span class="sr-only">操作</span></th>
</tr></x-slot:head>
@foreach ($members as $row => $member)
<tr>
	<td class="tnum">{{ $member->id }}</td>
	<td>{{ $member->kanri_id }}</td>
	<td>
	@if ($member->name_kana)<small class="text-muted">{{ $member->name_kana }}</small><br />@endif
	{{ $member->name }}
	</td>
	<td class="whitespace-nowrap text-right">
	{{-- $btnFontColor (color en línea del botón 確定 según la versión de UI del legacy) ya no se usa: el botón es x-ui.button primary --}}
	@php
	    $setMemberJs = 'setMember(' . \Illuminate\Support\Js::from((string) $member->cd) . ', ' . \Illuminate\Support\Js::from(e('【' . $member->id . '】  ' . $member->name)) . ');';
	    $detailJs = 'javascript:window.open(' . \Illuminate\Support\Js::from('/system/category1/inc/customer_detail.php?kaiin_cd=' . $member->cd . '&wintype=no_headers') . ", 'mywindow1', 'width=970, height=550, menubar=no, toolbar=no, scrollbars=yes');";
	@endphp
	<x-ui.button size="sm" variant="primary" value="確定" :onclick="$setMemberJs">確定</x-ui.button>
	<x-ui.button size="sm" :onclick="$detailJs" value="詳細">詳細</x-ui.button></td>
</tr>
@endforeach
</x-ui.table>
@else
<x-ui.empty icon="search" title="データが見つかりませんでした" />
@endif
