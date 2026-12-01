{{-- Barra 男性/女性/不明 y su leyenda (customer_sumup_list.php). Variables: $stats (breakdown()), $small (bool: versión _s de las celdas).
     UI moderna: segmentos flex; en línea solo el dato (ancho %) y el color de la paleta del legacy. --}}
@php
    $small = ! empty($small);
    $segments = [
        ['pct' => $stats['male_pct'], 'color' => '#8EBAF9', 'show' => $stats['male_pct'] > 0],
        ['pct' => $stats['female_pct'], 'color' => '#F98E8E', 'show' => $stats['female_pct'] > 0],
        ['pct' => $stats['unknown_pct'], 'color' => '#CCCCCC', 'show' => $stats['unknown_pct'] >= 1],
    ];
@endphp
<div class="flex w-full overflow-hidden rounded-ctl bg-surface2 {{ $small ? 'h-2.5' : 'h-7 text-xs' }}">@foreach ($segments as $seg)<div class="flex shrink-0 items-center justify-center overflow-hidden whitespace-nowrap text-black/75" style="width: {{ $seg['pct'] }}%; background: {{ $seg['color'] }};">@if (! $small && $seg['show'])<span>{{ $seg['pct'] }}%</span>@endif</div>@endforeach</div>

<ul class="mt-1.5 flex flex-wrap gap-x-4 gap-y-1 text-xs{{ $small ? ' flex-col' : '' }}">
<li class="inline-flex items-center gap-1.5"><span class="inline-block size-3 rounded-sm" style="background: #8EBAF9;"></span>男性<small>[{{ $stats['male'] }}人]</small></li>
<li class="inline-flex items-center gap-1.5"><span class="inline-block size-3 rounded-sm" style="background: #F98E8E;"></span>女性<small>[{{ $stats['female'] }}人]</small></li>
<li class="inline-flex items-center gap-1.5"><span class="inline-block size-3 rounded-sm" style="background: #CCCCCC;"></span>不明<small>[{{ $stats['unknown'] }}人]</small></li>
</ul>
