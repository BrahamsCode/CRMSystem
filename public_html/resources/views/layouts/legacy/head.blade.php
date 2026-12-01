{{-- <head> común del legacy (inc/head.php → Base::createHead): metas, favicon y CSS/JS según la versión de UI --}}
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />

<meta http-equiv="content-style-type" content="text/css" />
<meta http-equiv="content-script-type" content="text/javascript" />

<meta name="robots" content="noindex" />
<meta name="robots" content="nofollow" />
<meta name="robot-control" content="deny-all" />
<meta name="robots" content="none" />
<meta name="csrf-token" content="{{ csrf_token() }}" />

<link href="/system/img/favicon.ico" rel="shortcut icon" />
<link href="/system/img/favicon.png" rel="icon" type="image/png" />

@php
    // Base::createHead(['jquery' => …, 'jquery-ui' => …]): algunas pantallas usan un jQuery más nuevo
    $jquery = trim($__env->yieldContent('jquery')) ?: 'jquery-1.3.2.min.js';
    $jqueryUi = trim($__env->yieldContent('jquery_ui')) ?: 'jquery-ui-1.7.2.custom.min.js';
@endphp
@if (app(\App\Services\Nucleo\LegacyUi::class)->uiVersion() === '2')
<link href="/system/css/mainStyle.css" rel="stylesheet" type="text/css" media="all" />
<link href="/system/css/vRippleEffect.css" rel="stylesheet" type="text/css" media="all" />
<link href="/system/css/jquery.alerts.css" rel="stylesheet" type="text/css" media="all" />

<script type="text/javascript" src="/system/js/default.js"></script>
<script type="text/javascript" src="/system/js/{{ $jquery }}"></script>
<script type="text/javascript" src="/system/js/{{ $jqueryUi }}"></script>
<script type="text/javascript" src="/system/js/jquery-ui-dialog-compat.js"></script>
<script type="text/javascript" src="/system/js/crm2.js"></script>
<script type="text/javascript" src="/system/js/vRippleEffect-min.js"></script>
<script type="text/javascript" src="/system/js/jquery.alerts.js?v2"></script>
@else
<link href="/system/css/import.css" rel="stylesheet" type="text/css" media="all" />

<script type="text/javascript" src="/system/js/scrollsmoothly.js"></script>
<script type="text/javascript" src="/system/js/iepngfix.js"></script>
<script type="text/javascript" src="/system/js/default.js"></script>

<script type="text/javascript" src="/system/js/{{ $jquery }}"></script>
<script type="text/javascript" src="/system/js/{{ $jqueryUi }}"></script>
<script type="text/javascript" src="/system/js/jquery-ui-dialog-compat.js"></script>
@endif

{{-- Componentes x-ui.* de las vistas ya migradas (paso 1 de la UI moderna): también con CRM_UI=legacy. Sin efecto
     en el HTML del legacy (el CSS puente solo actúa dentro de .crm-legacy, que este layout no usa). --}}
@vite(['resources/css/app.css', 'resources/js/app.js'])

@include('layouts.legacy.csrf')
