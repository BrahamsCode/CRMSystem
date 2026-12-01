{{-- Navegación de mes del 予約・来店一覧 (reserve_calendar.php): «<< 前月» | 年月 | «翌月 >>», POST year/mon a la misma pantalla.
     Variables: $prevMonth, $nextMonth, $month (Carbon) --}}
<div class="flex flex-wrap items-center justify-between gap-3">
<form action="{{ route('admin.reservas.simple.calendar') }}" method="post">
@csrf
<x-ui.button size="sm" type="submit" icon="chevron-left">{{ $prevMonth->year }}年{{ $prevMonth->month }}月へ</x-ui.button>
<input type="hidden" name="year" value="{{ $prevMonth->year }}">
<input type="hidden" name="mon" value="{{ $prevMonth->month }}">
</form>
<span class="font-heading text-xl font-semibold tnum">{{ $month->year }}年{{ $month->month }}月</span>
<form action="{{ route('admin.reservas.simple.calendar') }}" method="post">
@csrf
<x-ui.button size="sm" type="submit" icon-right="chevron-right">{{ $nextMonth->year }}年{{ $nextMonth->month }}月へ</x-ui.button>
<input type="hidden" name="year" value="{{ $nextMonth->year }}">
<input type="hidden" name="mon" value="{{ $nextMonth->month }}">
</form>
</div>
