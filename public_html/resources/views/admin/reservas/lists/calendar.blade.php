{{--
    Legacy: system/category9/yoyaku/yoyaku_list_calendar.php (予約・来店一覧: reservas simples de tb_reserve por día).
    Variables:
      $month      Carbon     día 1 del mes mostrado (Asia/Tokyo).
      $prevMonth, $nextMonth Carbon día 1 del mes anterior / siguiente (botones «年月へ»).
      $shops      Collection tiendas visibles (cd, kaishamei): todas las no borradas (master) o la de la sesión.
      $weeks      array      semanas de 7 celdas; null = fuera del mes; si no:
                             ['day' => int, 'dayClass' => 'nowday'|'holiday'|'normalday', 'closed' => bool (休日 en tb_shop_work),
                              'count' => int (tb_reserve del día), 'ymd' => 'Ymd', 'dd' => 'Y/n/j'].
      $siteName   string     nombre del sitio (<title>).
    「表　示」 lleva al 予約表 de ese día (el legacy enviaba a yoyaku_list_time_table.php, descartado).
    UI moderna (paso 1, S3 en préstamo de S2): x-ui.card/button con el patrón de simple/calendar (b9305b3); mismos POST
    year/mon, mismo GET al 予約表 (d, dd, shop) y la misma rejilla calenderTable con scroll propio.
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', '予約一覧 - ' . $siteName)

@section('js')
{{-- inc/ac.php --}}
<script type="text/javascript">
$(document).ready(function() {
	$(".ac5").accordion({ collapsible: true , active: false});
	$(".ac5").accordion('option', 'active', 0);

});
</script>
@endsection

@section('content')
<x-ui.card title="予約・来店一覧">
@foreach (['top', 'bottom'] as $navPos)
@if ($navPos === 'bottom')
<div class="my-4 overflow-x-auto">
<table class="calenderTable min-w-[720px]">
<tr>
<th><span class="text-danger">日</span></th>
<th>月</th>
<th>火</th>
<th>水</th>
<th>木</th>
<th>金</th>
<th>土</th>
</tr>

@foreach ($weeks as $week)
<tr>
@foreach ($week as $cell)
@if ($cell === null)
<td>&nbsp;</td>
@else
<td{!! $cell['closed'] ? ' class="holidaySet"' : '' !!}><span class="{{ $cell['dayClass'] }}">{{ $cell['day'] }}</span><form action="{{ route('admin.reservas.timetable') }}" method="get" class="mt-1 grid gap-1">
@if ($shops->count() > 1)
@if ($cell['count'] > 0)
<span class="rounded-ctl bg-warning-soft px-1 text-xs">全<strong class="text-danger tnum">{{ $cell['count'] }}</strong>件</span>
@else
<span>&nbsp;</span>
@endif
@else
<span class="text-xs text-muted tnum">{{ '(' . $cell['count'] . '件)' }}</span><input type="hidden" name="shop" value="{{ $shops->first()?->cd }}" />
@endif
<input type="hidden" name="d" value="{{ $cell['ymd'] }}" ><input type="hidden" name="dd" id="{{ $cell['day'] }}" class="inputDay" value="{{ $cell['dd'] }}" ><x-ui.button size="sm" type="submit" :id="$cell['day']" class="inputDay" value="表　示">表　示</x-ui.button></form></td>
@endif
@endforeach
</tr>
@endforeach
</table>
</div>
@endif

{{-- Navegación de mes (arriba y abajo, como el legacy): mismos POST year/mon --}}
<div class="flex flex-wrap items-center justify-between gap-3">
<form action="{{ route('admin.reservas.list-calendar') }}" method="post">
@csrf
<x-ui.button size="sm" type="submit" icon="chevron-left">{{ $prevMonth->year }}年{{ $prevMonth->month }}月へ</x-ui.button>
<input type="hidden" name="year" value="{{ $prevMonth->year }}">
<input type="hidden" name="mon" value="{{ $prevMonth->month }}">
</form>
@if ($navPos === 'top')
<span class="font-heading text-xl font-semibold tnum">{{ $month->year }}年{{ $month->month }}月</span>
@endif
<form action="{{ route('admin.reservas.list-calendar') }}" method="post">
@csrf
<x-ui.button size="sm" type="submit" icon-right="chevron-right">{{ $nextMonth->year }}年{{ $nextMonth->month }}月へ</x-ui.button>
<input type="hidden" name="year" value="{{ $nextMonth->year }}">
<input type="hidden" name="mon" value="{{ $nextMonth->month }}">
</form>
</div>
@endforeach
</x-ui.card>
@endsection
