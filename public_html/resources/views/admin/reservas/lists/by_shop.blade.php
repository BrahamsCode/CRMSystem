{{--
    Legacy: system/category9/yoyaku/view_shop.php (予約一覧: 店舗毎予約数, sin cabecera ni menú lateral).
    Variables:
      $d          ?string `d` de la petición (Ymd), para la navegación.
      $month      Carbon  día 1 del mes mostrado (Asia/Tokyo).
      $prevMonth, $nextMonth string Ymd del último día del mes anterior y del día 1 del siguiente.
      $days       array   [['day' => 1, 'youbi' => '月', 'color' => '#000000'], …] un elemento por día del mes.
      $shops      Collection cd => kaishamei de las tiendas con disp_flg = '1' (orden cd).
      $counts     array   [shop_cd]['Y/m/d'] => reservas activas.
      $versionFlg string  '1' | '2' (el legacy cargaba time_table.css con '1'; la UI moderna usa resources/css/ui/reservas.css).
      $siteName   string  nombre del sitio (<title>).
      $isIos      bool    iPhone/iPad/iPod (CSS de iOS).
      $isTablet, $staffWord, $yoyakuSetsubiFlg, $freeYoyakuFlg: los de partials/yoyaku_navi.
--}}
@use('App\Services\Customers\LegacyPlain')
@extends('layouts.legacy-popup')

@section('title', '予約一覧 - ' . $siteName)

@section('css')
<link rel="stylesheet" type="text/css" href="{{ asset('legacy/system/css/popInline.css') }}">
@endsection

@section('js')
<script type="text/javascript" src="{{ asset('legacy/system/js/popInline.js') }}"></script>

<script type="text/javascript">
$(document).ready(function() {
	//ポップアップ用
	popIni();

});
</script>
@endsection

@section('content')
@include('admin.reservas.partials.yoyaku_navi')

@php
    // Color del día del legacy (#FF3333 日 / #3333FF 土) → tokens
    $dayClass = fn (string $color) => match (strtoupper($color)) { '#FF3333' => 'text-danger', '#3333FF' => 'text-info', default => '' };
@endphp

<div class="yoyakuDayControlArea my-4 flex flex-wrap items-center justify-center gap-3">
<x-ui.button size="sm" class="tsukiNaviBtn" icon="chevron-left" :href="route('admin.reservas.by-shop', ['d' => $prevMonth])">前月</x-ui.button>
<span class="hyoujiDate">{{ $month->format('Y') }}年{{ $month->format('m') }}月</span>
<x-ui.button size="sm" class="tsukiNaviBtn" icon-right="chevron-right" :href="route('admin.reservas.by-shop', ['d' => $nextMonth])">次月</x-ui.button>
</div>

<x-ui.card title="店舗毎予約数" flush>
<div class="max-w-full overflow-x-auto">

<table class="yoyakuShopTable TLF min-w-max border-collapse text-sm tnum">
<thead>
<tr>
<th class="viewShopTh1 sticky left-0 z-10"></th>
@foreach ($days as $day)
<th class="px-1.5 py-2 text-center text-xs font-medium"><span class="{{ $dayClass($day['color']) }}">{{ $day['day'] }}({{ $day['youbi'] }})</span></th>
@endforeach
</tr>
</thead>
<tbody>
@foreach ($shops as $cd => $kaishamei)
@php $bg = $loop->index % 2 == 1 ? 'bg' : ''; @endphp
<tr>
<th class="viewShopTh2 sticky left-0 z-10 max-w-48 truncate px-3 py-2 text-left font-medium {{ $bg }}" title="{{ LegacyPlain::text($kaishamei) }}">{{ LegacyPlain::text($kaishamei) }}</th>
@foreach ($days as $day)
@php
    $dayKey = $month->format('Y/m/') . sprintf('%02d', $day['day']);
    $dispKazu = (int) ($counts[$cd][$dayKey] ?? 0);
@endphp
<td class="text-center {{ $bg }}"><a href="{{ route('admin.reservas.timetable', ['d' => $month->format('Ym') . sprintf('%02d', $day['day']), 'shop' => $cd]) }}" class="{{ $dispKazu > 0 ? 'tt-count-on px-1.5 py-2 text-base font-bold text-danger' : 'px-1.5 py-2 text-muted' }}">{{ $dispKazu }}</a></td>
@endforeach
</tr>
@endforeach
</tbody>
</table>

</div>
</x-ui.card>
@endsection
