{{-- Portada de un módulo: system/category<N>/index.php (+ inc/entry_counter.php en 1 y 3).
     CRM_UI=moderna: cabecera del módulo, contadores como métricas y el menú del módulo en tarjetas de acceso rápido.
     CRM_UI=legacy: coverN.gif y las tablas tableBox6 del legacy. --}}
@extends('layouts.legacy')

@section('title', $systemName . 'トップ ' . ($titleSuffix ?? '- ' . $siteName))

@section('menu', $menuKey)

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac1").accordion('option', 'active', 0);
});
</script>
@endsection

@php
    $legacyUi = app(\App\Services\Nucleo\LegacyUi::class);
    if ($counter) {
        $list = '/system/category1/customer/customer_list.php?se_flg=1&act=up' . $counter['shopQuery'] . '&touroku_kubun=2';
        $active = '&disp_flg=' . urlencode('登録済');
        $left = '&disp_flg=' . urlencode('退会済');
        $fail = '&mailmaga_flg=' . urlencode('不達配信');
        $headings = ['all' => '顧客登録数 総計', 'month' => $counter['now']->format('n') . '月度 登録数', 'day' => $counter['now']->format('n') . '月' . $counter['now']->format('j') . '日 登録数'];
        $addUrl = fn ($c) => $list . $active . '&mailmaga_flg=' . ($c['from'] ? '&touroku_date_1=' . $c['from'] : '');
        $delUrl = fn ($c) => $category === 1
            ? $list . $left . '&mailmaga_flg=' . ($c['from'] ? '&update_date_1=' . $c['from'] : '')
            : $list . $active . $fail . ($c['from'] ? '&update_date_1=' . $c['from'] : '');
    }
@endphp

@section('content')
@if ($legacyUi->modern())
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
@else
<div class="contents cover"><img src="/system/img/cover{{ $category }}.gif" width="595" height="220" alt="{{ $systemName }}" />
<!-- / .contents --></div>

@if ($counter)
<div class="contents">
<ul class="tableList">
@foreach ($counter['counts'] as $period => $c)<li>
<table class="tableBox6">
  <thead>
    <tr>
      <th colspan="2">{{ $headings[$period] }}</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <th>登録数</th>
      <td><a href="{{ $addUrl($c) }}">{{ $c['add'] }}件</a></td>
    </tr>
@if ($category === 1)
    <tr>
      <th>解約数</th>
      <td><a href="{{ $delUrl($c) }}">{{ $c['del1'] }}件</a></td>
    </tr>
@else
    <tr>
      <th>不達確定数</th>
      <td><a href="{{ $delUrl($c) }}">{{ $c['del2'] }}件</a></td>
    </tr>
@endif
  </tbody>
</table>
</li>@endforeach
</ul>
<!-- / .contents --></div>
@endif
@endif
@endsection
