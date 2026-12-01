{{-- Legacy: system/category1/entrance/working_calendar.php (入退室一覧: calendario). Las flechas de mes son
     formularios GET (el legacy hacía POST a la misma página) y cada día envía dd = Y/n/j a admin.clientes.entries.index.
     Variables: $siteName, $month, $previous, $next (LegacyMonth),
       $days [día => ['open' => bool (no es 休日 en tb_shop_work), 'class' => nowday|holiday|normalday]],
       $firstWeekday (0 = domingo)
     UI moderna (S4 en préstamo de S2): x-ui.card con las flechas de mes (mismos GET year/mon) y la rejilla con las clases
     del legacy (holidaySet, nowday/holiday/normalday, inputDay, dd) estilizadas con tokens. --}}
@extends('layouts.legacy')

@section('menu', 'clientes')
@section('title', '営業日設定 - ' . $siteName)

@section('js')
<script type="text/javascript">
$(document).ready(function() {

	$(".ac2").accordion('option', 'active', 0);

});

</script>
@endsection

@php
    $daysInMonth = count($days);
    $weeks = (int) ceil(($daysInMonth + $firstWeekday) / 7);
    $openCount = count(array_filter($days, fn ($d) => $d['open']));
    $year = $month->start->year;
    $mon = $month->start->month;
@endphp

@section('content')
<x-ui.card title="入退室一覧" :description="'営業日数：' . $openCount . '／' . $daysInMonth">
<x-slot:actions>
@foreach ([[$previous, true], [$next, false]] as [$to, $back])
<form action="{{ route('admin.clientes.entries.calendar') }}" method="get">
<input type="hidden" name="year" value="{{ $to->start->year }}">
<input type="hidden" name="mon" value="{{ $to->start->month }}">
<x-ui.button type="submit" variant="ghost" size="sm" :icon="$back ? 'chevron-left' : null" :iconRight="$back ? null : 'chevron-right'">{{ $to->start->year }}年{{ $to->start->month }}月へ</x-ui.button>
</form>
@if ($back)<span class="px-2 text-lg font-semibold tnum">{{ $year }}年{{ $mon }}月</span>@endif
@endforeach
</x-slot:actions>

{{-- .holidaySet (休日) y .nowday/.holiday/.normalday: las clases del legacy, con estilo de tokens --}}
<div class="overflow-x-auto">
<table class="w-full table-fixed border-collapse text-center
  [&_th]:py-2 [&_th]:text-xs [&_th]:font-semibold [&_th]:text-muted
  [&_td]:h-20 [&_td]:border [&_td]:border-line [&_td]:p-0.5 sm:[&_td]:p-1 [&_td]:align-top
  [&_td.holidaySet]:bg-danger-soft
  [&_.nowday]:inline-flex [&_.nowday]:size-7 [&_.nowday]:items-center [&_.nowday]:justify-center [&_.nowday]:rounded-full [&_.nowday]:bg-accent [&_.nowday]:font-bold [&_.nowday]:text-on-accent
  [&_.holiday]:text-danger [&_.normalday]:inline-block [&_.normalday]:py-1">
<thead>
<tr>
<th class="text-danger">日</th>
<th>月</th>
<th>火</th>
<th>水</th>
<th>木</th>
<th>金</th>
<th>土</th>
</tr>
</thead>
<tbody>
@for ($i = 0; $i < $weeks; $i++)
<tr>
@for ($j = 0; $j < 7; $j++)
@php($day = 7 * $i + $j - $firstWeekday + 1)
@if (($i === 0 && $j < $firstWeekday) || $day > $daysInMonth)
<td>&nbsp;</td>
@else
<td{!! $days[$day]['open'] ? '' : ' class="holidaySet"' !!}><span class="{{ $days[$day]['class'] }}">{{ $day }}</span><form action="{{ route('admin.clientes.entries.index') }}" method="get" class="mt-1"><input type="hidden" name="dd" id="{{ $day }}" class="inputDay" value="{{ $year }}/{{ $mon }}/{{ $day }}" ><input type="submit" id="{{ $day }}" class="inputDay ui-btn ui-btn--sm w-full px-0 text-[11px] sm:text-xs" value="表　示"></form></td>
@endif
@endfor
</tr>
@endfor
</tbody>
</table>
</div>
</x-ui.card>
@endsection
