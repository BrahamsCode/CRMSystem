{{--
    Ventana emergente del legacy (popups de category*/inc/…): mismo <head>, sin cabecera, menú ni pie.
    Mismas secciones que layouts.legacy: title, css, js, content (más jquery, jquery_ui y body_class opcionales).
    CRM_UI=moderna: layouts/moderna/popup (tokens y CSS puente, sin CSS del legacy); legacy: layouts/legacy/popup-clasico.
--}}
@php
    $legacyUi = app(\App\Services\Nucleo\LegacyUi::class);
    // @section('ui_version', '1'|'2'): fuerza la UI clásica o la 2 solo en esta pantalla (NUCLEO.md §5)
    $legacyUi->forceUiVersion(trim($__env->yieldContent('ui_version')) ?: null);
    $category = $legacyUi->categoryFromUrl();
@endphp
@if ($legacyUi->modern())
@include('layouts.moderna.popup')
@else
@include('layouts.legacy.popup-clasico')
@endif
