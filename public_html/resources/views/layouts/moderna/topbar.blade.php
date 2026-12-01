{{--
    Barra superior del shell moderno: cajón (móvil), ruta (総合トップ › módulo › página), tienda actual, 仕入れ,
    ショートカット (tb_bookmark con sus permisos), お問合せ, サポート, 旧デザイン (solo con CRM_UI_ALTERNA_URL), tema y usuario
    (ログアウト).
    Mismos enlaces que la cabecera del legacy (inc/header.php). La tienda sale del staff al entrar, como el legacy:
    no hay cambio de tienda dentro de la sesión (se sale y se entra con otro staff).
    Variables: $legacyUi, $staff, $category, $isTopPage, $pageTitle.
--}}
@php
    $moduleName = $isTopPage ? '' : $legacyUi->moduleName($category);
    $heading = $legacyUi->pageHeading($legacyUi->sectionText($pageTitle)); // la sección llega escapada: se escapa una vez, con {{ }}
    $bookmarks = $legacyUi->bookmarks($staff);
    $shopName = $legacyUi->currentShopName($staff);
    $userName = (string) $staff?->loginUserName();
    $shiireUrl = $legacyUi->shiireUrl($staff);
    $alternateUiUrl = $legacyUi->alternateUiUrl();
@endphp
<header class="crm-top">
<button type="button" class="crm-tb crm-burger" @click="drawer = !drawer" :aria-expanded="drawer.toString()" aria-expanded="false" aria-controls="crm-nav" aria-label="メニュー">{!! \App\Support\Ui\Icons::svg('menu', 22) !!}</button>

<ol class="crm-crumbs" aria-label="現在地">
@if ($isTopPage)
<li><span aria-current="page">{{ $heading }}</span></li>
@else
<li><a href="/system/select.php">{!! \App\Support\Ui\Icons::svg('home', 16) !!}<span class="crm-hide-sm">総合トップ</span></a><span class="crm-crumb-sep" aria-hidden="true">/</span></li>
@if ($moduleName !== '' && $moduleName !== $heading)
<li><a href="/system/category{{ $category }}/">{{ $moduleName }}</a><span class="crm-crumb-sep" aria-hidden="true">/</span></li>
@endif
<li><span aria-current="page">{{ $heading }}</span></li>
@endif
</ol>

<span class="crm-top-spacer"></span>

@if ($shopName !== '')
<span class="crm-tb crm-tb-chip crm-hide-sm" title="ログイン中の店舗">{!! \App\Support\Ui\Icons::svg('store', 17) !!}<span>{{ $shopName }}</span></span>
@endif

@if ($shiireUrl)
<a class="crm-tb" href="{{ $shiireUrl }}" target="_blank" rel="noopener" title="仕入れ">{!! \App\Support\Ui\Icons::svg('cart', 19) !!}<span class="crm-hide-sm">仕入れ</span></a>
@endif

@if ($bookmarks->isNotEmpty())
<div class="crm-dd" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
<button type="button" class="crm-tb" @click="open = !open" :aria-expanded="open.toString()" aria-expanded="false" aria-haspopup="true" title="ショートカット">{!! \App\Support\Ui\Icons::svg('bookmark', 19) !!}<span class="crm-hide-sm">ショートカット</span></button>
<div class="crm-dd-panel" x-show="open" x-transition.opacity.duration.120ms x-cloak>
<p class="crm-dd-head">ショートカット</p>
@foreach ($bookmarks as $bookmark)
<a class="crm-dd-item" href="{{ $bookmark->targetUrl() }}">{!! \App\Support\Ui\Icons::svg('arrow-right', 16) !!}{{ $bookmark->bookmark_name }}</a>
@endforeach
</div>
</div>
@endif

<a class="crm-tb" href="javascript:void(0)" onclick="javascript:window.open('/system/contact/?wintype=no_headers', 'mywindow1', 'width=970, height=550, menubar=no, toolbar=no, scrollbars=yes');return false" title="お問合せ">{!! \App\Support\Ui\Icons::svg('mail', 19) !!}<span class="crm-hide-sm">お問合せ</span></a>

@if ($legacyUi->isCrmsDomain())
<a class="crm-tb crm-hide-sm" href="http://crm-s.jp/user_support/" target="_blank" rel="noopener" title="サポート">{!! \App\Support\Ui\Icons::svg('help', 19) !!}</a>
@endif

@if ($alternateUiUrl)
<a class="crm-tb" href="{{ $alternateUiUrl }}" title="旧デザイン">{!! \App\Support\Ui\Icons::svg('history', 19) !!}<span class="crm-hide-sm">旧デザイン</span></a>
@endif

@include('layouts.moderna.theme-menu')

@if ($staff)
<div class="crm-dd" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
<button type="button" class="crm-tb" @click="open = !open" :aria-expanded="open.toString()" aria-expanded="false" aria-haspopup="true" aria-label="{{ $userName }}">
<span class="crm-avatar" aria-hidden="true">{{ mb_substr($userName !== '' ? $userName : 'C', 0, 1) }}</span>
<span class="crm-user-name crm-hide-sm">{{ $userName }}</span>{!! \App\Support\Ui\Icons::svg('chevron-down', 16, 'crm-hide-sm') !!}
</button>
<div class="crm-dd-panel crm-dd-panel--narrow" x-show="open" x-transition.opacity.duration.120ms x-cloak>
<div class="crm-dd-user"><strong>{{ $userName }}</strong>@if ($shopName !== '')<small>{{ $shopName }}</small>@endif</div>
<div class="crm-dd-sep"></div>
<a class="crm-dd-item" href="/system/select.php">{!! \App\Support\Ui\Icons::svg('grid', 17) !!}総合トップ</a>
<a class="crm-dd-item" href="/system/logout.php">{!! \App\Support\Ui\Icons::svg('log-out', 17) !!}ログアウト</a>
</div>
</div>
@endif
</header>
