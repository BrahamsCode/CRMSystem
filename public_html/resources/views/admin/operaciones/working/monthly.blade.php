{{-- Legacy: system/category5/working/working_list.php (スタッフ一覧). El menú del legacy la tiene comentada.
     Cambios: 休憩回数 cuenta los 外出 reales (el legacy daba 1回 sin ninguno) y 労働時間 usa el redondeo de 15 min
     que el legacy no podía calcular (error fatal en PHP 8). Ver WorkingTotals.
     Variables: $screen, $kensu, $page, $maxPage, $total, $from, $staff, $days [cd => WorkingTotals::dayRow()], $day,
       $fields, $words, $shops, $belongposts
     UI moderna (2026-12-01): búsqueda en tarjeta, tabla x-ui con scroll propio, paginador con el aspecto de x-ui.pager. --}}
@extends('layouts.legacy')

@section('menu', 'operaciones')

@section('title', 'スタッフ一覧 - '.($siteName ?? ''))

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac2").accordion('option', 'active', 0);
});
</script>
<script type="text/javascript">
//表示件数の制御
function kensuSet(parts){
	document.form_search.kensu.value = parts.value;
	document.form_search.act.value = "kensuSet";
	document.form_search.submit();
}
</script>
@endsection

@section('content')
<x-ui.page-header title="スタッフ一覧" />
@include('admin.operaciones.working.partials.summary-search-form')

<x-ui.card title="スタッフ一覧" flush>
<div class="form">
@if ($total > 0)
<div class="flex flex-wrap items-end justify-between gap-3 px-5 py-4">
@include('admin.operaciones.working.partials.summary-pager', ['part' => 'kensu'])
<p class="m-0 text-sm"><span class="attention">{{ $from + 1 }}件～{{ $from + $kensu }}件目/{{ $total }}件中</span><span class="ml-4">{{ $day }}日</span></p>
</div>

<div class="ui-table-wrap rounded-none border-x-0 border-b-0 shadow-none">
<table class="ui-table">
<thead>
  <tr>
    <th scope="col">スタッフID</th>
    <th scope="col">名前</th>
    <th scope="col">出勤時間</th>
    <th scope="col">退勤時間</th>
    <th scope="col">労働時間</th>
    <th scope="col">休憩回数</th>
    <th scope="col">出勤状況</th>
    <th scope="col">出勤区分</th>
    <th scope="col"><span class="sr-only">編集</span></th>
  </tr>
</thead>
<tbody>
@foreach ($staff as $i => $member)
@php($d = $days[$member->cd])
  <tr>
    <td>{{ $member->id }}</td>
    <td class="font-bold whitespace-nowrap"><span title="{!! e($member->name_kana, false) !!}">{!! e($member->name, false) !!}</span></td>
    <td>{{ $d['in'] }}</td>
    <td>{{ $d['out'] }}</td>
    <td class="whitespace-nowrap">@if ($d['in'] !== null){{ $d['hours'] }}時間{{ $d['mins'] }}分@endif</td>
    <td>@if ($d['in'] !== null){{ $d['breaks'] }}回@endif</td>
    <td>@if ($d['in'] !== null){{ $d['flag'] }}@else<span class="text-warning font-bold">休</span>@endif</td>
    <td>{{ $d['kubun'] ?: '' }}</td>
    <td class="text-muted">編集</td>
  </tr>
@endforeach
</tbody>
</table>
</div>
@else
<x-ui.empty icon="search" title="検索条件に合ったスタッフは、見つかりませんでした。再度検索してください" />
@endif

<div class="px-5 pt-2">
@include('admin.operaciones.working.partials.summary-pager', ['part' => 'links'])
</div>
</div>
</x-ui.card>
@endsection
