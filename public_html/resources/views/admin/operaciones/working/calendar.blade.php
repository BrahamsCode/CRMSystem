{{-- Legacy: system/category5/working/working_calendar.php (勤怠一覧, calendario).
     UI moderna (2026-12-01): rejilla con partials/calendar-styles (lista en móvil); mismos formularios GET por día.
     Cambios: las flechas de mes y el 表示 de cada día son formularios GET (el legacy hacía POST) y apuntan a las rutas nuevas.
     Variables: $month, $previous, $next (LegacyMonth), $days [día => ['open' => bool, 'class' => nowday|holiday|normalday]],
       $firstWeekday (0 = domingo), $shops (tiendas que puede ver) --}}
@extends('layouts.legacy')

@section('menu', 'operaciones')

@section('title', '勤怠一覧 - '.($siteName ?? ''))

@section('css')
@include('admin.operaciones.partials.calendar-styles')
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac2").accordion('option', 'active', 0);
});
</script>
@endsection

@php
    $nav = function (\App\Services\Operaciones\LegacyMonth $to, string $float, bool $back) {
        $label = $back
            ? '&lt;&lt;&nbsp;'.$to->start->year.'年'.$to->start->month.'月へ'
            : $to->start->year.'年'.$to->start->month.'月へ&nbsp;&gt;&gt;';

        return '<form action="'.e(route('admin.operaciones.working.calendar')).'" method="get">'."\n"
            .'<input type="submit" class="ui-btn ui-btn--sm" value="'.$label.'">'."\n"
            .'<input type="hidden" name="year" value="'.$to->start->year.'">'."\n"
            .'<input type="hidden" name="mon" value="'.$to->start->month.'">'."\n"
            .'</form>';
    };
    $daysInMonth = count($days);
    $weeks = (int) ceil(($daysInMonth + $firstWeekday) / 7);
    $openCount = count(array_filter($days, fn ($d) => $d['open']));
    $w = ['日', '月', '火', '水', '木', '金', '土'];
@endphp

@section('content')
<x-ui.page-header title="勤怠一覧" />

<div class="btnBox mb-4 flex flex-wrap items-center justify-between gap-3">
{!! $nav($previous, 'left', true) !!}

<span class="text3L bold text-lg order-first w-full text-center sm:order-none sm:w-auto">{{ $month->start->year }}年{{ $month->start->month }}月</span>

{!! $nav($next, 'right', false) !!}
</div>

<div class="op-cal" role="table" aria-label="{{ $month->start->year }}年{{ $month->start->month }}月">
<div class="op-cal__week" role="row">
@foreach ($w as $j => $wd)
<div role="columnheader">@if ($j === 0)<span class="attention holiday">{{ $wd }}</span>@else{{ $wd }}@endif</div>
@endforeach
</div>
<div class="op-cal__grid">
@for ($i = 0; $i < $weeks; $i++)
@for ($j = 0; $j < 7; $j++)
@php($day = 7 * $i + $j - $firstWeekday + 1)
@if (($i === 0 && $j < $firstWeekday) || $day > $daysInMonth)
<div class="op-cal__cell op-cal__cell--empty" aria-hidden="true"></div>
@else
<div class="op-cal__cell{{ $days[$day]['open'] ? '' : ' holidaySet' }}" role="cell"><span class="op-cal__day"><span class="{{ $days[$day]['class'] }}">{{ $day }}</span><span class="op-cal__wd">({{ $w[$j] }})</span></span><form action="{{ route('admin.operaciones.working.day') }}" method="get">@if ($shops->count() > 1)<select name="shop_cd" class="ui-select" aria-label="{{ $day }}日 店舗">@foreach ($shops as $shop)<option value="{{ $shop->cd }}">{!! e($shop->kaishamei, false) !!}</option>@endforeach</select>@else<input type="hidden" name="shop_cd" value="{{ $shops->first()?->cd }}" />@endif<input type="hidden" name="dd" class="inputDay" value="{{ $month->start->year }}/{{ $month->start->month }}/{{ $day }}" ><input type="submit" class="inputDay ui-btn ui-btn--sm" value="表　示"></form></div>
@endif
@endfor
@endfor
</div>
</div>

<div class="btnBox mt-4 flex flex-wrap items-center justify-between gap-3">
{!! $nav($previous, 'left', true) !!}

<span class="order-first w-full text-center sm:order-none sm:w-auto">営業日数：{{ $openCount }}／{{ $daysInMonth }}</span>

{!! $nav($next, 'right', false) !!}
</div>
@endsection
