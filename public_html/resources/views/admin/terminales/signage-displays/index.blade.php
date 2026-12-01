{{--
    ディスプレイ 一覧 (legacy: system/category7/digital_signage/display_list.php).

    Contrato de datos:
      $displays  LengthAwarePaginator<SignageDisplay>  tb_display con disp_flg = '1' (filtrado por tienda)
                 ORDER BY rank; perPage = $kensu. Columnas usadas: cd, name, comment, rank,
                 programName  string|null  name del tb_c7_movie_program de tb_c7_movie_program_cds
                                           (disp_flg <> '9'). El legacy deja la celda vacía (pg_fetch_result
                                           con fila '' ya devolvía NULL en PHP 7): pasar null para igualarlo.
      $kensu     int     filas por página (10 por defecto)
      $siteName  string  (compartida por el núcleo) nombre del sitio para el <title>

    Request leído directamente (como el legacy con $_REQUEST): page, kensu (para los ▲▼).

    Rutas:
      GET|POST admin.terminales.signage-displays.index  (form_search envía por POST)
      GET      admin.terminales.signage-displays.sort   (▲▼: thisCd, thisRow, kind=up|down, page, kensu)
      GET      admin.terminales.signage-displays.show   ({cd} + page, kensu)
--}}
@extends('layouts.legacy')

@section('menu', 'terminales')

@section('title', 'ディスプレイ管理  - ' . ($siteName ?? ''))

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac1").accordion('option', 'active', 0);
});
</script>

<script type="text/javascript">
//表示件数の制御

function kensuSet(parts){
	document.form_search.kensu.value = parts.value;
	document.form_search.submit();
}

</script>
@endsection

@section('content')
@php
    $page = $displays->currentPage();
    $maxPage = $displays->lastPage();
    $rowCount = $displays->count();
@endphp

<form method="post" name="form_search" id="form_search" class="displayNone" action="{{ route('admin.terminales.signage-displays.index') }}">
@csrf
<input type="hidden" name="kensu" id="kensu" value="{{ $kensu }}" />
<input type="hidden" name="page" id="page" value="1" />
</form>

<div class="cnt-page">
<x-ui.page-header title="ディスプレイ管理">
<x-slot:actions>
@include('admin.terminales.partials.sub-navi', ['family' => 'displays'])
</x-slot:actions>
</x-ui.page-header>

@if ($rowCount > 0)
<x-ui.card :description="$displays->total() . '件の該当結果がありました。'" flush>
<x-slot:actions>
@include('admin.terminales.partials.kensu-select', ['kensu' => $kensu])
</x-slot:actions>
<x-ui.table>
<x-slot:head>
  <tr>
    <th scope="col" class="is-num">ID</th>
    <th scope="col">端末名</th>
    <th scope="col">メモ</th>
    <th scope="col">放映プログラム</th>
    <th scope="col"><span class="sr-only">詳細</span></th>
    <th scope="col">並び</th>
  </tr>
</x-slot:head>
@foreach ($displays as $display)
  <tr>
    <td class="is-num">{{ $display->cd }}</td>
    <td>{{ $display->name }}</td>
    <td class="cnt-clip">{{ $display->comment }}</td>
    <td>{{ $display->programName ?? '' }}</td>
    <td><x-ui.button size="sm" icon="search" :href="route('admin.terminales.signage-displays.show', [$display->cd, 'page' => $page, 'kensu' => $kensu])">詳細</x-ui.button></td>
    <td>
      @include('admin.terminales.partials.sort-arrows', [
          'position' => null,
          'upUrl' => ($loop->index > 0 || $page != 1) ? route('admin.terminales.signage-displays.sort', ['page' => request('page'), 'kensu' => request('kensu'), 'thisCd' => $display->cd, 'thisRow' => $display->rank, 'kind' => 'up']) : null,
          'downUrl' => ($page != $maxPage || $loop->index < $rowCount - 1) ? route('admin.terminales.signage-displays.sort', ['page' => request('page'), 'kensu' => request('kensu'), 'thisCd' => $display->cd, 'thisRow' => $display->rank, 'kind' => 'down']) : null,
      ])
    </td>
  </tr>
@endforeach
</x-ui.table>
</x-ui.card>

@include('admin.terminales.partials.pagination', ['paginator' => $displays, 'baseUrl' => route('admin.terminales.signage-displays.index')])
@else
<x-ui.card><x-ui.empty icon="inbox" title="ディスプレイ管理データはありません。" /></x-ui.card>
@endif
</div>
@endsection
