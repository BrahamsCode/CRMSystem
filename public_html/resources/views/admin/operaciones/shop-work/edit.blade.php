{{-- Legacy: system/category5/config/shop_work_calendar.php (営業日設定).
     UI moderna (2026-12-01): rejilla .op-cal (resources/css/ui/operaciones.css, lista en móvil) con la misma casilla por día.
     Las flechas de mes son formularios GET (el legacy hacía POST a la misma página).
     Variables: $month, $previous, $next (LegacyMonth), $days [día => ['open' => bool, 'class' => nowday|holiday|normalday]],
       $firstWeekday (0 = domingo) --}}
@extends('layouts.legacy')

@section('menu', 'operaciones')

@section('title', '営業日設定 - '.($siteName ?? ''))

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac4").accordion('option', 'active', 0);
});
</script>
@endsection

@php
    $nav = function (\App\Services\Operaciones\LegacyMonth $to, string $float, bool $back) {
        $label = $back
            ? '&lt;&lt;&nbsp;'.$to->start->year.'年'.$to->start->month.'月へ'
            : $to->start->year.'年'.$to->start->month.'月へ&nbsp;&gt;&gt;';

        return '<form action="'.e(route('admin.operaciones.shop-work.edit')).'" method="get" style="float: '.$float.'">'."\n"
            .'<input type="submit" class="ui-btn ui-btn--sm" value="'.$label.'">'."\n"
            .'<input type="hidden" name="year" id="year" value="'.$to->start->year.'">'."\n"
            .'<input type="hidden" name="mon" id="mon" value="'.$to->start->month.'">'."\n"
            .'</form>';
    };
    $daysInMonth = count($days);
    $weeks = (int) ceil(($daysInMonth + $firstWeekday) / 7);
    $openCount = count(array_filter($days, fn ($d) => $d['open']));
@endphp

@section('content')
@php($w = ['日', '月', '火', '水', '木', '金', '土'])
<x-ui.page-header title="営業日設定" />

<div class="btnBox mb-4 flex flex-wrap items-center justify-between gap-3">
{!! $nav($previous, 'left', true) !!}
<p class="order-first m-0 w-full text-center sm:order-none sm:w-auto"><span class="text3L bold text-lg">{{ $month->start->year }}年{{ $month->start->month }}月</span><br /><span class="text-sm">営業<span class="attention text-danger">休日</span>をチェックしてください</span></p>
{!! $nav($next, 'right', false) !!}
</div>

<form action="{{ route('admin.operaciones.shop-work.update') }}" method="post">
@csrf
@method('PUT')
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
<div class="op-cal__cell{{ $days[$day]['open'] ? '' : ' holidaySet' }}" role="cell"><span class="op-cal__day"><span class="{{ $days[$day]['class'] }}"><label for="{{ $day }}">{{ $day }}</label></span><span class="op-cal__wd">({{ $w[$j] }})</span></span><label for="{{ $day }}" class="inline-flex items-center gap-2"><input type="checkbox" name="{{ $day }}" id="{{ $day }}" class="inputDay" value="0" @checked(! $days[$day]['open'])></label></div>
@endif
@endfor
@endfor
</div>
</div>

<div class="btnBox mt-4 flex justify-center">
<input type="hidden" name="year" id="year" value="{{ $month->start->year }}">
<input type="hidden" name="mon" id="mon" value="{{ $month->start->month }}">
<input type="submit" class="ui-btn ui-btn--primary" value="更新">
</div>
</form>

<div class="btnBox mt-4 flex flex-wrap items-center justify-between gap-3">
{!! $nav($previous, 'left', true) !!}
<span class="order-first w-full text-center sm:order-none sm:w-auto">営業日数：{{ $openCount }}／{{ $daysInMonth }}</span>
{!! $nav($next, 'right', false) !!}
</div>
@endsection
