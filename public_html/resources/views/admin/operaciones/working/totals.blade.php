{{-- Legacy: system/category5/working/working_total_list.php (スタッフ勤怠集計一覧). El menú del legacy la tiene comentada.
     Las celdas son las del legacy salvo 今月の出勤時間, que aquí suma 労働時間 (el legacy repetía los días):
     普通残業 = 欠勤日数, 休日残業 = 外出 del día y 休日出勤 = 帰社 del día, tal cual (pendiente de Antony).
     Variables: $screen, $kensu, $page, $maxPage, $total, $from, $staff, $totals [cd => WorkingTotals::month()],
       $fields, $words, $shops, $belongposts
     UI moderna (2026-12-01): búsqueda en tarjeta, tabla x-ui con scroll propio, paginador con el aspecto de x-ui.pager. --}}
@extends('layouts.legacy')

@section('menu', 'operaciones')

@section('title', 'スタッフ勤怠集計一覧 - '.($siteName ?? ''))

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
<x-ui.page-header title="スタッフ勤怠集計一覧" />
@include('admin.operaciones.working.partials.summary-search-form')

<x-ui.card title="スタッフ勤怠集計一覧" flush>
<div class="form">
@if ($total > 0)
<div class="flex flex-wrap items-end justify-between gap-3 px-5 py-4">
@include('admin.operaciones.working.partials.summary-pager', ['part' => 'kensu'])
<p class="m-0 text-sm"><span class="attention">{{ $from + 1 }}件～{{ $from + $kensu }}件目/{{ $total }}件中</span></p>
</div>

<div class="ui-table-wrap rounded-none border-x-0 border-b-0 shadow-none">
<table class="ui-table">
<thead>
  <tr>
    <th scope="col">スタッフID</th>
    <th scope="col">名前</th>
    <th scope="col">今月の出勤日数</th>
    <th scope="col">今月の出勤時間</th>
<!--    <th>欠勤日数</th>-->
    <th scope="col">今月の普通残業時間</th>
    <th scope="col">今月の休日残業時間</th>
    <th scope="col">今月の休日出勤時間</th>
  </tr>
</thead>
<tbody>
@foreach ($staff as $i => $member)
@php($t = $totals[$member->cd])
  <tr>
    <td>{{ $member->id }}</td>
    <td class="font-bold whitespace-nowrap"><span title="{!! e($member->name_kana, false) !!}">{!! e($member->name, false) !!}</span></td>
    <td>{{ $t['attendanceDays'] }}</td>
    <td>{{ intdiv($t['workMinutes'], 60) }}時間{{ $t['workMinutes'] % 60 }}分</td>
    <td>{{ $t['absenceDays'] }}</td>
    <td>{{ $t['outTime'] }}</td>
    <td>{{ $t['backTime'] }}</td>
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
