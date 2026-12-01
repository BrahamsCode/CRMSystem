{{--
    放映素材 一覧 (legacy: system/category7/digital_signage/screen_saver_list.php).

    Contrato de datos:
      $materials  LengthAwarePaginator<SignageMaterial>  tb_screensaver con disp_flg = '1' y
                  tb_display_cd = $displayCd (si hay), ORDER BY rank; perPage = $kensu.
                  Columnas usadas: cd, title, comment, filetype, rank.
      $displays   Collection<SignageDisplay>  tb_display con disp_flg = '1' ORDER BY rank (cd, name)
      $displayCd  int|null  display elegido; si no llega, el primero de $displays (como el legacy)
      $kensu      int       filas por página (10 por defecto)
      $siteName   string    (compartida por el núcleo) nombre del sitio para el <title>

    Request leído directamente (como el legacy con $_REQUEST): page, kensu (para los ▲▼).

    Rutas:
      GET|POST admin.terminales.signage-materials.index   (form_search y form1 envían por POST)
      GET      admin.terminales.signage-materials.sort    (▲▼: thisCd, thisRow, kind=up|down, page, kensu, display_cd)
      GET      admin.terminales.signage-materials.show    ({cd} + page, kensu, display_cd)

    UI moderna (paso 1, S4): ▲▼ con partials/sort-arrows (misma URL de sort); el select display_cd del form1
    lleva id propio (display_cd ya es el hidden de form_search).

    Nota: el legacy usa aquí $title = 放映プログラム管理 (no 放映ファイル管理); se conserva el texto.
--}}
@extends('layouts.legacy')

@section('menu', 'terminales')

@section('title', '放映プログラム管理  - ' . ($siteName ?? ''))

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac1").accordion('option', 'active', 0);
});

//表示件数の制御

function kensuSet(parts){
	document.form_search.kensu.value = parts.value;
	document.form_search.submit();
}

</script>
@endsection

@section('content')
@php
    $page = $materials->currentPage();
    $maxPage = $materials->lastPage();
    $rowCount = $materials->count();
@endphp

<form method="post" name="form_search" id="form_search" class="displayNone" action="{{ route('admin.terminales.signage-materials.index') }}">
@csrf
<input type="hidden" name="kensu" id="kensu" value="{{ $kensu }}" />
<input type="hidden" name="display_cd" id="display_cd" value="{{ $displayCd }}" />
<input type="hidden" name="page" id="page" value="1" />
</form>

<div class="cnt-page">
<x-ui.page-header title="放映プログラム管理">
<x-slot:actions>
@include('admin.terminales.partials.sub-navi', [
    'family' => 'materials',
    'createQuery' => ['tb_display_cd' => (int) $displayCd],
    'listQuery' => ['page' => '', 'kensu' => (int) request('kensu'), 'display_cd' => (int) $displayCd],
])
</x-slot:actions>
</x-ui.page-header>

<form method="post" name="form1" id="form1" class="form" action="{{ route('admin.terminales.signage-materials.index') }}">
@csrf
<input type="hidden" name="kensu" id="kensu" value="{{ $kensu }}" />
<x-ui.toolbar>
<x-ui.field label="放映プログラム管理 抽出" for="display_cd_select">
<select name="display_cd" id="display_cd_select" class="ui-select">
@foreach ($displays as $display)
<option value="{{ $display->cd }}"{{ $displayCd == $display->cd ? ' selected' : '' }}>{{ $display->name }}</option>
@endforeach
</select>
</x-ui.field>
<x-slot:actions>
<x-ui.button variant="primary" type="submit" name="submit" value="表示" icon="filter">表示</x-ui.button>
</x-slot:actions>
</x-ui.toolbar>
</form>

@if ($rowCount > 0)
<x-ui.card :description="$materials->total() . '件の該当結果がありました。'" flush>
<x-slot:actions>
@include('admin.terminales.partials.kensu-select', ['kensu' => $kensu])
</x-slot:actions>
<x-ui.table>
<x-slot:head>
  <tr>
    <th scope="col" class="is-num">ID</th>
    <th scope="col">タイトル</th>
    <th scope="col">内容</th>
    <th scope="col">タイプ</th>
    <th scope="col"><span class="sr-only">詳細</span></th>
    <th scope="col">並び</th>
  </tr>
</x-slot:head>
@foreach ($materials as $material)
  <tr>
    <td class="is-num">{{ $material->cd }}</td>
    <td>{{ $material->title }}</td>
    <td class="cnt-clip">{{ $material->comment }}</td>
    <td><x-ui.badge>{{ $material->filetype }}</x-ui.badge></td>
    <td><x-ui.button size="sm" icon="search" :href="route('admin.terminales.signage-materials.show', [$material->cd, 'page' => $page, 'kensu' => $kensu, 'display_cd' => $displayCd])">詳細</x-ui.button></td>
    <td>
      @include('admin.terminales.partials.sort-arrows', [
          'position' => $material->rank,
          'upUrl' => ($loop->index > 0 || $page != 1) ? route('admin.terminales.signage-materials.sort', ['page' => request('page'), 'kensu' => request('kensu'), 'thisCd' => $material->cd, 'thisRow' => $material->rank, 'kind' => 'up', 'display_cd' => $displayCd]) : null,
          'downUrl' => ($page != $maxPage || $loop->index < $rowCount - 1) ? route('admin.terminales.signage-materials.sort', ['page' => request('page'), 'kensu' => request('kensu'), 'thisCd' => $material->cd, 'thisRow' => $material->rank, 'kind' => 'down', 'display_cd' => $displayCd]) : null,
      ])
    </td>
  </tr>
@endforeach
</x-ui.table>
</x-ui.card>

@include('admin.terminales.partials.pagination', ['paginator' => $materials, 'baseUrl' => route('admin.terminales.signage-materials.index')])
@else
<x-ui.card><x-ui.empty icon="inbox" title="放映プログラム管理データはありません。" /></x-ui.card>
@endif
</div>
@endsection
