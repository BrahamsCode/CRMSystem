{{--
    Layout moderno simple: sin rail ni menú del panel, con los mismos tokens, componentes y modo oscuro.
    Para pantallas con navegación propia (gestión de signage/, S4) o páginas sueltas.

      @extends('layouts.moderno-simple')
      @section('title', '…')                 <title> completo
      @section('heading', '…')               opcional: título en la barra superior (sin él, el del <title>)
      @section('home', '/signage/')           opcional: enlace del logo (sin él, /system/select.php)
      @section('actions') … @endsection      opcional: botones a la derecha de la barra superior
      @section('css') / @section('js')       <link>/<style> y <script> propios
      @section('content') … @endsection      contenido (usar los componentes x-ui.*)
    Opcionales: @section('jquery', '…') carga jQuery, jQuery UI y el CSRF del legacy (sin él no se cargan),
    @section('legacy', '1') envuelve el contenido en .crm-legacy (CSS puente) para vistas aún no migradas,
    @section('body_class', '…').
--}}
@php
    $legacyUi = app(\App\Services\Nucleo\LegacyUi::class);
    $withLegacyJs = $__env->hasSection('jquery');
    // Las secciones llegan escapadas (HTML): texto plano y {{ }} abajo, para escapar una sola vez
    $title = trim($legacyUi->sectionText($__env->yieldContent('title')));
    $heading = $__env->hasSection('heading') ? trim($legacyUi->sectionText($__env->yieldContent('heading'))) : $legacyUi->pageHeading($title);
    $legacyContent = $__env->hasSection('legacy');
@endphp
<!DOCTYPE html>
<html lang="ja" data-ui="moderna">
<head>
@include('layouts.moderna.head', ['withLegacyJs' => $withLegacyJs])

@yield('css')

@yield('js')

<title>{{ $title }}</title>
</head>

<body id="pTop"@if ($__env->hasSection('body_class')) class="{{ trim($__env->yieldContent('body_class')) }}"@endif>

<div class="crm-app crm-app--simple">
<a class="crm-skip" href="#crm-main">本文へ移動</a>
<header class="crm-simple-top">
<a href="{{ $__env->hasSection('home') ? trim($__env->yieldContent('home')) : '/system/select.php' }}" class="crm-brand" aria-label="トップ">CRM</a>
<p class="crm-simple-title">{{ $heading }}</p>
<span class="crm-top-spacer"></span>
@yield('actions')
@include('layouts.moderna.theme-menu')
</header>

<main id="crm-main" class="crm-main" tabindex="-1">
@if ($legacyContent)
<div class="crm-legacy"><div class="main">@yield('content')</div></div>
@else
@yield('content')
@endif
</main>
</div>

</body>
</html>
