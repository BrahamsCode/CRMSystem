{{--
    Layout del sistema del personal, idéntico al legacy (inc/head.php + header.php + left_navi<N>.php + footer.php).
    Contrato (CONVENCIONES §4, NUCLEO.md):
      @extends('layouts.legacy')
      @section('title', '顧客検索 -総合業務管理システム-')   título completo, como el <title> del legacy
      @section('menu', 'clientes')                         menú lateral: config/menu/clientes.php (sin menú = una columna)
      @section('css') … @endsection                        <link>/<style> propios de la pantalla
      @section('js') … @endsection                         <script> propios (después de jQuery y del CSRF)
      @section('content') … @endsection                    dentro de <div class="main">
    Opcionales: @section('jquery', 'jquery-1.11.2.min.js'), @section('jquery_ui', 'jquery-ui-1.11.4.min.js'),
    @section('body_class', '…') (se agrega a pageCategory<N>), @section('wrapClass', 'customerDetail') (se agrega a .wrap).

    Dos caras con el mismo contrato (fase de UI moderna, Doc/contratos/UI-MODERNA.md): CRM_UI=moderna (por defecto)
    pinta layouts/moderna/panel (rail, menú del módulo, barra superior, sin CSS del legacy); CRM_UI=legacy pinta
    layouts/legacy/clasico (cabecera, menú y CSS del legacy).
--}}
@php
    $legacyUi = app(\App\Services\Nucleo\LegacyUi::class);
    // @section('ui_version', '1'|'2'): fuerza la UI clásica o la 2 solo en esta pantalla (NUCLEO.md §5)
    $legacyUi->forceUiVersion(trim($__env->yieldContent('ui_version')) ?: null);
    $staff = auth('admin')->user();
    $menuKey = trim($__env->yieldContent('menu'));
    $menu = $menuKey !== '' ? $legacyUi->menu($menuKey, $staff) : null;
    $category = $legacyUi->categoryFromUrl() ?? ($menu['category'] ?? null);
    $isTopPage = $__env->hasSection('top_page');
@endphp
@if ($legacyUi->modern())
@include('layouts.moderna.panel')
@else
@include('layouts.legacy.clasico')
@endif
