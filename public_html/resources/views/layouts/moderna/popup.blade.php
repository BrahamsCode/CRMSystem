{{--
    Ventana emergente moderna (layouts.legacy-popup con CRM_UI=moderna): mismo <head> moderno, sin rail, menú ni
    barra superior. Contenido en .crm-legacy > .wrap > .main, como el popup del legacy (#container .wrap .main).
    Variables de layouts.legacy-popup: $legacyUi, $category.
--}}
<!DOCTYPE html>
<html lang="ja" data-ui="moderna"@if ($category !== null) data-category="{{ $category }}"@endif>
<head>
@include('layouts.moderna.head')

@yield('css')

@yield('js')

<title>@yield('title')</title>
</head>

<body id="pTop" class="pageCategory{{ $legacyUi->pageCategory($category) }}{{ $__env->hasSection('body_class') ? ' ' . trim($__env->yieldContent('body_class')) : '' }}">

<div class="crm-app crm-app--popup">
<main class="crm-main">
<div id="container" class="crm-legacy">
<div class="wrap{{ $__env->hasSection('wrapClass') ? ' ' . trim($__env->yieldContent('wrapClass')) : '' }}">
<div class="main">

@yield('content')

<!-- / .main --></div>
<!-- / .wrap --></div>
<!-- / #container --></div>
</main>
</div>

</body>
</html>
