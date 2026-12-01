{{--
    Portada moderna de un módulo (CRM_UI=moderna): cabecera con icono y resumen, contadores de socios (si los hay) y el
    menú del módulo en tarjetas de acceso rápido. La usan category-top (1, 3, 5, 6, 7) y base/index (category0).
    Variables: $category, $systemName, $menuKey; opcionales $counter, $headings, $addUrl, $delUrl (contadores).
--}}
@php
    $legacyUi = app(\App\Services\Nucleo\LegacyUi::class);
    $counter ??= null;
@endphp
@php
    $menu = $legacyUi->menu($menuKey, auth('admin')->user());
@endphp
<div class="crm-cover">
<div class="crm-cover__hero">
<span class="crm-cover__icon">{!! \App\Support\Ui\Icons::svg($legacyUi->moduleIcon($category), 28) !!}</span>
<div>
<h1 class="crm-cover__title">{{ $systemName }}</h1>
@if ($legacyUi->moduleDescription($category) !== '')<p class="crm-cover__desc">{{ $legacyUi->moduleDescription($category) }}</p>@endif
</div>
</div>

@if ($counter)
<div class="ui-stats crm-counter">
@foreach ($counter['counts'] as $period => $c)
<div class="ui-stat">
<span class="ui-stat__label">{!! \App\Support\Ui\Icons::svg($period === 'all' ? 'users' : ($period === 'month' ? 'calendar' : 'clock'), 16) !!}{{ $headings[$period] }}</span>
<div class="crm-counter__rows">
<a href="{{ $addUrl($c) }}" class="crm-counter__row"><span>登録数</span><strong class="ui-stat__value">{{ number_format($c['add']) }}<span class="ui-stat__unit">件</span></strong></a>
@if ($category === 1)
<a href="{{ $delUrl($c) }}" class="crm-counter__row crm-counter__row--minus"><span>解約数</span><strong>{{ number_format($c['del1']) }}<span class="ui-stat__unit">件</span></strong></a>
@else
<a href="{{ $delUrl($c) }}" class="crm-counter__row crm-counter__row--minus"><span>不達確定数</span><strong>{{ number_format($c['del2']) }}<span class="ui-stat__unit">件</span></strong></a>
@endif
</div>
</div>
@endforeach
</div>
@endif

@if ($menu && $menu['blocks'])
<div class="crm-quick">
@foreach ($menu['blocks'] as $block)
@if ($block['links'])
<section class="crm-quick__card">
<h2 class="crm-quick__title">{{ $block['title'] }}</h2>
<ul class="crm-quick__links">
@foreach ($block['links'] as $link)
<li><a href="{{ $link['url'] }}"@if (! empty($link['target'])) target="{{ $link['target'] }}"@endif>{{ $link['label'] }}{!! \App\Support\Ui\Icons::svg('chevron-right', 16) !!}</a></li>
@endforeach
</ul>
</section>
@endif
@endforeach
</div>
@endif
</div>
