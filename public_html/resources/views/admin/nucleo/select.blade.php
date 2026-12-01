{{-- システム選択: system/select.php del legacy (sin sus efectos secundarios: sync con POS, normalizaciones).
     CRM_UI=moderna: tarjetas de módulos con su color e icono; CRM_UI=legacy: la lista functionSelect del legacy. --}}
@extends('layouts.legacy')

@section('title', 'システム選択 - ' . $legacyUi->siteName())

@section('top_page', '1')

@unless ($legacyUi->modern())
@section('js')
<script type="text/javascript">
$(document).ready(function() {
@if ($legacyUi->uiVersion() === '2')
	$('.functionSelect li a, .functionSelect2 li a').vRippleEffect({ color: '#FFFFFF' });
@endif
});

</script>
@endsection
@endunless

@section('content')
@if ($legacyUi->modern())
<div id="systemSelectContents" class="crm-select">
<div class="ui-page-header">
<div>
<h1 id="systemSelectTitle" class="ui-page-header__title">機能選択</h1>
<p id="systemSelectExplain" class="ui-page-header__desc">ご利用になりたい機能を選択してください。</p>
</div>
</div>

<ul class="crm-modules" aria-labelledby="systemSelectTitle">
@foreach ($modules as $module)
<li id="functionSelect_{{ $module->cd }}" style="--crm-mod: var(--crm-mod-{{ $module->cd }})">
<a href="category{{ $module->cd }}/" class="crm-module">
<span class="crm-module__icon">{!! \App\Support\Ui\Icons::svg($legacyUi->moduleIcon($module->cd), 24) !!}</span>
<span class="crm-module__name">{{ $module->system_name }}</span>
@if ($legacyUi->moduleDescription($module->cd) !== '')<span class="crm-module__desc">{{ $legacyUi->moduleDescription($module->cd) }}</span>@endif
<span class="crm-module__go">{!! \App\Support\Ui\Icons::svg('arrow-right', 18) !!}</span>
</a>
</li>
@endforeach
@if ($legacyUi->isCrmsDomain())
<li id="functionSelect_support" style="--crm-mod: var(--crm-faint)">
<a href="http://crm-s.jp/user_support/" target="_blank" rel="noopener" class="crm-module">
<span class="crm-module__icon">{!! \App\Support\Ui\Icons::svg('help', 24) !!}</span>
<span class="crm-module__name">サポート</span>
<span class="crm-module__desc">CRM System ユーザーサポート</span>
<span class="crm-module__go">{!! \App\Support\Ui\Icons::svg('external', 18) !!}</span>
</a>
</li>
@endif
</ul>
</div>
@else
<div id="systemSelectContents" class="contents">

<p id="systemSelectTitle" class="h2Title">■機能選択</p>

<p id="systemSelectExplain">ご利用になりたい機能を選択してください。</p>

<ul class="functionSelect{{ $modules->count() > 5 ? '2' : '' }}">@foreach ($modules as $module)<li id="functionSelect_{{ $module->cd }}"><a onclick="javascript:location.href='category{{ $module->cd }}/';">{!! $legacyUi->part('functionSelect', ['cd' => $module->cd, 'system_name' => $module->system_name]) !!}</a></li>@endforeach @if ($legacyUi->isCrmsDomain())<li id="functionSelect_support"><a href="http://crm-s.jp/user_support/" target="_blank">{!! $legacyUi->part('functionSelect', ['cd' => '_support', 'system_name' => 'サポート']) !!}</a></li>@endif</ul>


<!-- / .contents --></div>
@endif
@endsection
