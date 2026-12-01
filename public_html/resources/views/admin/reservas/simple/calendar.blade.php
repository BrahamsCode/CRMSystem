{{-- Legacy: system/category3/reservation/reserve_calendar.php (予約・来店一覧: tb_reserve por día del mes).
     Variables:
       $month                  Carbon día 1 del mes mostrado (Asia/Tokyo)
       $prevMonth, $nextMonth  Carbon día 1 del mes anterior / siguiente
       $shops                  Collection tiendas visibles (cd, kaishamei): todas las no borradas (master) o la de la sesión
       $weeks                  semanas de ReservationListService::simpleCalendar() (null = fuera del mes; si no day, dayClass,
                               closed (休日 de tb_shop_work), count (reservas del día: todas las tiendas si hay varias), dd 'Y/n/j')
       $siteName               nombre del sitio --}}
@use('App\Services\Customers\LegacyPlain')
@extends('layouts.legacy')

@section('menu', 'promocion')
@section('title', '予約一覧 - ' . $siteName)

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac5").accordion({ collapsible: true , active: false});
	$(".ac5").accordion('option', 'active', 0);
	window.scroll(0,0);

});
</script>
@endsection

@section('content')
@php
    // Navegación de mes (arriba y abajo, como el legacy): mismos POST year/mon
    $monthNav = function () use ($prevMonth, $nextMonth, $month) {
        return view('admin.reservas.simple.partials.month-nav', compact('prevMonth', 'nextMonth', 'month'));
    };
@endphp
<x-ui.card title="予約・来店一覧">
{!! $monthNav() !!}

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
<td{!! $cell['closed'] ? ' class="holidaySet"' : '' !!}><span class="{{ $cell['dayClass'] }}">{{ $cell['day'] }}</span><form action="{{ route('admin.reservas.simple.index') }}" method="post" class="mt-1 grid gap-1">@csrf
@if ($shops->count() > 1)
<select name="shop_cd" class="w-full"><option value="">全店舗</option>@foreach ($shops as $shop)<option value="{{ $shop->cd }}">{{ LegacyPlain::text($shop->kaishamei) }}</option>@endforeach</select>@if ($cell['count'] > 0)<span class="rounded-ctl bg-warning-soft px-1 text-xs">全<strong class="text-danger tnum">{{ $cell['count'] }}</strong>件</span>@else<span>&nbsp;</span>@endif
@else
<span class="text-xs text-muted tnum">({{ $cell['count'] }}件)</span><input type="hidden" name="shop_cd" value="{{ $shops->first()?->cd }}" />
@endif
<input type="hidden" name="dd" id="{{ $cell['day'] }}" class="inputDay" value="{{ $cell['dd'] }}" ><x-ui.button size="sm" type="submit" :id="$cell['day']" class="inputDay" value="表　示">表　示</x-ui.button></form></td>
@endif
@endforeach
</tr>
@endforeach
</table>
</div>

{!! $monthNav() !!}
</x-ui.card>
@endsection
