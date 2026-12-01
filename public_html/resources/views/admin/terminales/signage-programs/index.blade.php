{{--
    放映プログラム 一覧 (legacy: system/category7/digital_signage/movie_program_list.php).

    Contrato de datos:
      $programs  LengthAwarePaginator<SignageProgram>  tb_c7_movie_program con disp_flg = '1' (filtrado por
                 tienda) ORDER BY rank; perPage = $kensu. Columnas usadas: cd, name, disp_conf, comment.
      $kensu     int     filas por página (10 por defecto)
      $siteName  string  (compartida por el núcleo) nombre del sitio para el <title>

    Rutas:
      GET|POST admin.terminales.signage-programs.index  (form_search envía por POST)
      GET      admin.terminales.signage-programs.show   ({cd} + page, kensu)

    El legacy tiene la columna 並び (▲▼) comentada: no se muestra y no hay ruta sort para programas.
--}}
@extends('layouts.legacy')

@section('menu', 'terminales')

@section('title', '放映プログラム管理  - ' . ($siteName ?? ''))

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
    $page = $programs->currentPage();
@endphp

<form method="post" name="form_search" id="form_search" class="movie_programNone" action="{{ route('admin.terminales.signage-programs.index') }}">
@csrf
<input type="hidden" name="kensu" id="kensu" value="{{ $kensu }}" />
<input type="hidden" name="page" id="page" value="1" />
</form>

<div class="cnt-page">
<x-ui.page-header title="放映プログラム管理">
<x-slot:actions>
@include('admin.terminales.partials.sub-navi', ['family' => 'programs'])
</x-slot:actions>
</x-ui.page-header>

@if ($programs->count() > 0)
<x-ui.card :description="$programs->total() . '件の該当結果がありました。'" flush>
<x-slot:actions>
@include('admin.terminales.partials.kensu-select', ['kensu' => $kensu])
</x-slot:actions>
<x-ui.table>
<x-slot:head>
  <tr>
    <th scope="col" class="is-num">ID</th>
    <th scope="col">番組名</th>
    <th scope="col">システム</th>
    <th scope="col">メモ</th>
    <th scope="col"><span class="sr-only">詳細</span></th>
  </tr>
</x-slot:head>
@foreach ($programs as $program)
  <tr>
    <td class="is-num">{{ $program->cd }}</td>
    <td>{{ $program->name }}</td>
    <td>{{ $program->disp_conf == '1' ? 'ユーザ設定「放映プログラム」' : ($program->disp_conf == '2' ? 'システム内蔵「出力画面」' : '') }}</td>
    <td class="cnt-clip">{{ $program->comment }}</td>
    <td><x-ui.button size="sm" icon="search" :href="route('admin.terminales.signage-programs.show', [$program->cd, 'page' => $page, 'kensu' => $kensu])">詳細</x-ui.button></td>
{{-- Columna 並び (▲▼) comentada en el legacy --}}
  </tr>
@endforeach
</x-ui.table>
</x-ui.card>

@include('admin.terminales.partials.pagination', ['paginator' => $programs, 'baseUrl' => route('admin.terminales.signage-programs.index')])
@else
<x-ui.card><x-ui.empty icon="inbox" title="放映プログラム管理データはありません。" /></x-ui.card>
@endif
</div>
@endsection
