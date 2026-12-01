{{-- Barra por décadas y su leyenda. Variables: $ages (breakdown()['male_ages'|'female_ages']), $barColors y $legendColors (8 colores, 10代…80代).
     UI moderna: segmentos flex; en línea solo el dato (ancho %) y el color de la paleta del legacy. --}}
@php $ageList = \App\Services\Customers\Reports\CustomerStatisticsService::AGES; @endphp
<div class="flex h-7 w-full overflow-hidden rounded-ctl bg-surface2 text-xs">@foreach ($ageList as $i => $age)<div class="flex shrink-0 items-center justify-center overflow-hidden whitespace-nowrap text-black/75" style="width: {{ $ages['ages'][$age]['pct'] }}%; background: {{ $barColors[$i] }};" title="{{ $age }}代 {{ $ages['ages'][$age]['pct'] }}%">@if ($ages['ages'][$age]['pct'] > 0)<span>{{ $age }}代 {{ $ages['ages'][$age]['pct'] }}%</span>@endif</div>@endforeach<div class="flex shrink-0 items-center justify-center overflow-hidden whitespace-nowrap text-black/75" style="width: {{ $ages['other_pct'] }}%; background: #CCCCCC;">@if ($ages['other_pct'] > 0)<span>{{ $ages['other_pct'] }}%</span>@endif</div></div>

<ul class="mt-1.5 flex flex-wrap gap-x-4 gap-y-1 text-xs">
@foreach ($ageList as $i => $age)
<li class="inline-flex items-center gap-1.5"><span class="inline-block size-3 rounded-sm" style="background: {{ $legendColors[$i] }};"></span>{{ $age }}代<small>[{{ $ages['ages'][$age]['count'] }}人]</small></li>
@endforeach
<li class="inline-flex items-center gap-1.5"><span class="inline-block size-3 rounded-sm" style="background: #CCCCCC;"></span>その他 {{ $ages['other_pct'] }}% <small>[{{ $ages['other'] }}人]</small></li>
</ul>
