{{-- Leyenda por décadas de las celdas: mini barra (100 % = 100 px, como el legacy) + texto. Variables: $ages, $colors (8 colores) --}}
<ul class="mt-1.5 space-y-1 text-xs">
@foreach (\App\Services\Customers\Reports\CustomerStatisticsService::AGES as $i => $age)
<li class="flex items-center gap-2"><span class="inline-flex h-2.5 w-[100px] shrink-0 overflow-hidden rounded-sm bg-surface2"><span class="h-full" style="width: {{ $ages['ages'][$age]['pct'] }}%; background: {{ $colors[$i] }};"></span></span><span>{{ $age }}代 {{ $ages['ages'][$age]['pct'] }}% <small>[{{ $ages['ages'][$age]['count'] }}人]</small></span></li>
@endforeach
<li class="flex items-center gap-2"><span class="inline-flex h-2.5 w-[100px] shrink-0 overflow-hidden rounded-sm bg-surface2"><span class="h-full" style="width: {{ $ages['other_pct'] }}%; background: #CCCCCC;"></span></span><span>その他 {{ $ages['other_pct'] }}% <small>[{{ $ages['other'] }}人]</small></span></li>
</ul>
