{{-- Legacy: system/category5/staff/staff_list.php (スタッフ一覧) con inc/search_set1.php.
     UI moderna (x-ui.*, 2026-12-01): mismos formularios (form_search, form_change_page), campos y páginas; 前へ/次へ como texto.
     Variables:
       $act         '' (solo formulario) | 'up' | 'return'
       $kensu       表示件数
       $page        página actual
       $list        null sin búsqueda; si no, ['total', 'from', 'rows', 'maxPage']
       $fields      tb_koumoku de tb_staff con 検索 marcado
       $words       valores del formulario guardados en la sesión
       $shops       tiendas activas (登録店舗)
       $belongposts nombres de tb_belongpost (所属部署) --}}
@extends('layouts.legacy')

@section('menu', 'operaciones')

@section('title', 'スタッフ一覧 - '.($siteName ?? ''))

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
function ChangePage(page){
	document.form_change_page.page.value = page;
	document.form_change_page.submit();
}
</script>
@endsection

@section('content')
<form method="get" name="form_change_page" id="form_change_page" action="{{ route('admin.operaciones.staff.index') }}#result">
<input type="hidden" name="act" value="{{ $act }}">
<input type="hidden" name="kensu" value="{{ $kensu }}">
<input type="hidden" name="page" id="page" value="{{ $page }}" />
</form>

<x-ui.page-header title="スタッフ一覧" />

<form method="post" name="form_search" id="form_search" class="form" action="{{ route('admin.operaciones.staff.search') }}">
@csrf
<x-ui.card title="スタッフ検索" class="mb-5">
@include('admin.operaciones.staff.partials.search-fields')
<x-slot:footer>
<div class="btnBox flex flex-wrap items-center justify-end gap-3">
<input type="hidden" name="act" value="up" />
<input type="hidden" name="kensu" id="kensu" value="{{ $kensu }}" />
<input type="hidden" name="se_flg" value="1" />
<a href="{{ route('admin.operaciones.staff.index') }}" class="ui-btn ui-btn--ghost">検索条件クリア</a>
<input type="submit" name="search_staff" class="ui-btn ui-btn--primary" value="この条件で抽出する" />
</div>
</x-slot:footer>
</x-ui.card>
</form>

<div id="result">
<x-ui.card title="スタッフ一覧" flush>
@if ($list !== null)
<x-slot:actions>
<p class="m-0 text-sm"><span class="text3L attention">{{ $list['total'] }}</span>件見つかりました。</p>
@can('nucleo.master')
<form action="{{ route('admin.operaciones.staff.csv') }}" method="post">
@csrf
<input type="hidden" name="titleflg" value="1" />
<x-ui.button type="submit" name="enter" id="enter" value="この条件でCSV出力する" icon="download" size="sm">この条件でCSV出力する</x-ui.button>
</form>
@endcan
</x-slot:actions>
@endif
<div class="form">
@if (($list['total'] ?? 0) > 0)
<div class="flex flex-wrap items-end justify-between gap-3 px-5 py-4">
<x-ui.field label="表示件数" for="kensu_act" class="maxListLength mb-0">
<select name="kensu_act" id="kensu_act" class="selectBox ui-select w-auto" onchange="kensuSet(this)">
@for ($i = 1; $i <= 5; $i++)
<option value="{{ $i * 10 }}" @selected($kensu === $i * 10)>{{ $i * 10 }}</option>
@endfor
</select>
</x-ui.field>
<p class="m-0 text-sm"><span class="attention">{{ $list['from'] + 1 }}件～{{ $list['from'] + $list['rows']->count() }}件目/{{ $list['total'] }}件中</span></p>
</div>

<div class="ui-table-wrap rounded-none border-x-0 border-b-0 shadow-none">
<table class="ui-table">
<thead>
  <tr>
    <th scope="col">スタッフID</th>
    <th scope="col">名前</th>
    <th scope="col"><span class="sr-only">詳細</span></th>
  </tr>
</thead>
<tbody>
@foreach ($list['rows'] as $staff)
  <tr>
    {{-- tb_staff se guarda con get_form2 (ya escapado): se pinta tal cual, como el legacy --}}
    <td>{!! $staff->id !!}</td>
    <td class="font-bold"><span title="{!! $staff->name_kana !!}">{!! $staff->name !!}</span></td>
    <td class="text-right">
	@can('kengen.1024.1')
	<form method="get" name="staff_detail{{ $loop->index }}" action="{{ route('admin.operaciones.staff.show', $staff->cd) }}">
		<input type="submit" class="ui-btn ui-btn--sm" value="詳細" />
		<input type="hidden" name="act" value="{{ $act }}" />
		<input type="hidden" name="page" value="{{ $page }}" />
		<input type="hidden" name="kensu" value="{{ $kensu }}" />
	</form>
	@endcan
	</td>
  </tr>
@endforeach
</tbody>
</table>
</div>

<nav class="ui-pager mb-5" aria-label="ページ">
@if ($page != 1 && $kensu < $list['total'])
<a href="#" rel="prev" onclick="ChangePage({{ $page - 1 }}); return false;"><x-ui.icon name="chevron-left" :size="16" />前へ</a>
@endif
@if ($list['maxPage'] > 1)
@for ($l = max(1, $page - 5); $l <= min($list['maxPage'], $page + 5); $l++)
@if ($l == $page)
<span aria-current="page">{{ $l }}</span>
@else
<a href="#" onclick="ChangePage({{ $l }}); return false;">{{ $l }}</a>
@endif
@endfor
@endif
@if ($page < $list['maxPage'])
<a href="#" rel="next" onclick="ChangePage({{ $page + 1 }}); return false;">次へ<x-ui.icon name="chevron-right" :size="16" /></a>
@endif
</nav>
@else
<x-ui.empty icon="search" title="検索条件に合ったスタッフは、見つかりませんでした。再度検索してください" />
@endif
</div>
</x-ui.card>
</div>
@endsection
