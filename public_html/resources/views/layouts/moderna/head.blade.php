{{--
    <head> del layout moderno (layouts.legacy, layouts.legacy-popup y layouts.moderno-simple con CRM_UI=moderna).
    Sin las hojas CSS del legacy (carpeta css de system): el aspecto sale de resources/css/app.css (tokens, componentes y CSS puente).
    Sí carga las mismas librerías JS que las vistas dan por cargadas (Doc/qa/ui-operaciones.md §2.6):
    jQuery (@section('jquery')), jQuery UI (@section('jquery_ui')), el compat de dialog, default.js, jquery.alerts
    (jAlert/jConfirm, también con la UI clásica) y el CSRF de jQuery y los <form method="post">.
    Variables opcionales: $withLegacyJs (false en el layout simple si la vista no pide jQuery).
--}}
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
<meta name="robots" content="noindex, nofollow" />
<meta name="csrf-token" content="{{ csrf_token() }}" />
<meta name="color-scheme" content="light dark" />

<link href="/system/img/favicon.ico" rel="shortcut icon" />
<link href="/system/img/favicon.png" rel="icon" type="image/png" />

{{-- Tema elegido por cada usuario (localStorage «crm-ui»): se aplica antes de pintar para que no parpadee --}}
<script>
(function () {
    var d = document.documentElement, s = {};
    try { s = JSON.parse(window.localStorage.getItem('crm-ui') || '{}') || {}; } catch (e) {}
    if (s.theme && s.theme !== 'coral') { d.setAttribute('data-theme', s.theme); }
    var mode = s.mode || 'light';
    if (mode === 'system') { mode = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'; }
    d.setAttribute('data-mode', mode);
})();
</script>

@vite(['resources/css/app.css', 'resources/js/app.js'])

@if ($withLegacyJs ?? true)
@php
    $jquery = trim($__env->yieldContent('jquery')) ?: 'jquery-1.3.2.min.js';
    $jqueryUi = trim($__env->yieldContent('jquery_ui')) ?: 'jquery-ui-1.7.2.custom.min.js';
@endphp
<script type="text/javascript" src="/system/js/default.js"></script>
<script type="text/javascript" src="/system/js/{{ $jquery }}"></script>
<script type="text/javascript" src="/system/js/{{ $jqueryUi }}"></script>
<script type="text/javascript" src="/system/js/jquery-ui-dialog-compat.js"></script>
<script type="text/javascript" src="/system/js/jquery.alerts.js?v2"></script>

{{-- Menú del módulo: las vistas llaman $(".acN").accordion('option', 'active', 0) para abrir su bloque.
     En el layout moderno el menú es Alpine: este reemplazo abre el grupo (data-open + evento crm-open) y nunca
     lanza «cannot call methods on accordion prior to initialization» (jQuery UI 1.11), que cortaría el ready.
     Se instala otra vez en DOMContentLoaded por si la vista carga su propio jQuery UI. --}}
<script type="text/javascript">
(function () {
    function install() {
        var $ = window.jQuery;
        if (!$ || !$.fn || ($.fn.accordion && $.fn.accordion.crmShim)) { return; }
        var shim = function (opt, key, val) {
            var open = (opt === 'option' && key === 'active' && val === 0) || (opt && typeof opt === 'object' && opt.active === 0);
            if (open) {
                this.each(function () {
                    if (this.className && /(^|\s)crm-group(\s|$)/.test(this.className)) {
                        this.setAttribute('data-open', '1');
                        try { this.dispatchEvent(new CustomEvent('crm-open')); } catch (e) {}
                    }
                });
            }
            return (opt === 'option' && typeof key === 'string' && arguments.length === 2) ? undefined : this;
        };
        shim.crmShim = true;
        $.fn.accordion = shim;
    }
    install();
    if (window.jQuery) { window.jQuery(install); }
    document.addEventListener('DOMContentLoaded', install);
})();
</script>

@include('layouts.legacy.csrf')
@endif
