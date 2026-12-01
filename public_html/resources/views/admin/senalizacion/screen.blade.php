{{--
    Pantalla de gestión de signage/ (list/*.php, index.php). UI moderna (paso 1, S4): layouts.moderno-simple (sin el
    menú del panel, como pidió S0) con el CSS puente (.crm-legacy) para el cuerpo del legacy (screens/<name>.php) y
    los estilos .cnt-signage de ui/contenido.css. El menú lateral (inc/side.php) pasa a la barra partials/side.
    Los <script> de la pantalla van al final del contenido, después del HTML, como en el legacy (inc/footer.php).
--}}
@extends('layouts.moderno-simple')

@section('title', '管理画面')
@section('heading', 'サイネージ管理画面')
@section('home', route('admin.senalizacion.index'))
@section('jquery', 'jquery-1.3.2.min.js')
@section('legacy', '1')
@section('body_class', 'cnt-signage-body')

@section('actions')
<a href="/system/select.php" class="ui-btn ui-btn--ghost ui-btn--sm" title="戻る"><x-ui.icon name="log-out" :size="16" /><span class="sr-only">戻る</span></a>
@endsection

@section('css')
{!! $parts['head'] !!}
@endsection

@section('content')
<div class="cnt-signage">
@include('admin.senalizacion.partials.side')

<div id="layout">
{!! $parts['main'] !!}
</div>
</div>

@include('admin.senalizacion.partials.footer')
{!! $parts['scripts'] !!}
@endsection
