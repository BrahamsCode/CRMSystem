{{--
    Legacy: system/category2/index.php (販売管理トップ). Sin variables propias ($siteName la pone el núcleo).
    El legacy imprime $base_title_system_array['system_name'], que en category2 no se define: título 「トップ - …」 y alt vacío.
    CRM_UI=moderna: la misma portada que el resto de módulos (admin.nucleo.partials.portada: cabecera y menú en tarjetas).
    CRM_UI=legacy: cover2.gif como el legacy.
--}}
@extends('layouts.legacy')

@section('title', 'トップ - ' . $siteName)

@section('menu', 'ventas')

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac1").accordion('option', 'active', 0);
});
</script>
@endsection

@php
    $legacyUi = app(\App\Services\Nucleo\LegacyUi::class);
@endphp

@section('content')
@if ($legacyUi->modern())
@include('admin.nucleo.partials.portada', [
    'category' => 2,
    'systemName' => (string) \App\Models\BaseSystem::query()->where('cd', 2)->value('system_name') ?: '売上管理',
    'menuKey' => 'ventas',
])
@else
<div class="contents cover"><img src="{{ asset('legacy/system/img/cover2.gif') }}" width="595" height="220" alt="" />
<!-- / .contents --></div>

<div class="contents">

<!-- / .contents --></div>
@endif
@endsection
