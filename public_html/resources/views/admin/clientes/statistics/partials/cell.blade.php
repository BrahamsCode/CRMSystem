{{-- Contenido de una celda (año, prefectura u ocupación). Variables: $stats, $totalLabel ('総数' o '■計'), $maleColors, $femaleColors --}}
<p class="text-sm [&>span]:font-heading [&>span]:text-base [&>span]:font-bold [&>span]:text-accent-fg">{{ $totalLabel }}：<span>{{ $stats['all'] }}</span> 人</p>

@include('admin.clientes.statistics.partials.sex-bar', ['stats' => $stats, 'small' => true])

<p class="mt-3 text-sm [&>span]:font-bold [&>span]:text-accent-fg">■男性：<span>{{ $stats['male'] }}</span> 人</p>

@include('admin.clientes.statistics.partials.age-list-small', ['ages' => $stats['male_ages'], 'colors' => $maleColors])

<p class="mt-3 text-sm [&>span]:font-bold [&>span]:text-accent-fg">■女性：<span>{{ $stats['female'] }}</span> 人</p>

@include('admin.clientes.statistics.partials.age-list-small', ['ages' => $stats['female_ages'], 'colors' => $femaleColors])
