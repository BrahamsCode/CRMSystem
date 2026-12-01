{{--
    Shell moderno del panel del personal (CRM_UI=moderna). Lo incluye layouts.legacy: mismo contrato de secciones
    (title, menu, css, js, content, body_class, wrapClass, top_page, jquery, jquery_ui), así que las vistas no cambian.
    Variables de layouts.legacy: $legacyUi, $staff, $menu, $category, $isTopPage.
    - <body id="pTop" class="pageCategory<N>…">: igual que el legacy (pruebas y CSS/JS de página lo usan).
    - El contenido va en .crm-legacy > .wrap > .main: CSS puente para las vistas aún no migradas.
--}}
@php
    $wrapClass = $__env->hasSection('wrapClass') ? ' ' . trim($__env->yieldContent('wrapClass')) : '';
    $pageTitle = trim($__env->yieldContent('title'));
@endphp
<!DOCTYPE html>
<html lang="ja" data-ui="moderna"@if ($category !== null) data-category="{{ $category }}"@endif>
<head>
@include('layouts.moderna.head')

@yield('css')

@yield('js')

<title>@yield('title')</title>
</head>

<body id="pTop" class="pageCategory{{ $legacyUi->pageCategory($category) }}{{ $__env->hasSection('body_class') ? ' ' . trim($__env->yieldContent('body_class')) : '' }}">

<div class="crm-app" x-data="crmShell" :class="{ 'is-drawer': drawer }" @keydown.escape.window="drawer = false">
<a class="crm-skip" href="#crm-main">本文へ移動</a>

@include('layouts.moderna.nav')

<div class="crm-drawer-backdrop" @click="drawer = false" aria-hidden="true"></div>

<div class="crm-body">
@include('layouts.moderna.topbar', ['pageTitle' => $pageTitle])

<main id="crm-main" class="crm-main" tabindex="-1">
<div id="container" class="crm-legacy">
<div class="wrap{{ $menu ? '' : ' oneColumn' }}{{ $wrapClass }}">
<div class="main">

@yield('content')

<!-- / .main --></div>
<!-- / .wrap --></div>
<!-- / #container --></div>
</main>

<footer class="crm-foot">
<span>Copyright &copy; {{ $legacyUi->siteName() }} All Rights Reserved.</span>
<a href="#pTop">このページのトップへ</a>
</footer>
</div>
</div>

</body>
</html>
