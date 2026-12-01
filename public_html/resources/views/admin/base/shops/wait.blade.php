{{-- Pantalla intermedia del legacy (*_register.php): "登録中です" / "削除中です" y refresco a los 2 s
     UI moderna (2026-12-01; S5 en préstamo): mismo mensaje y refresco en una tarjeta; el ■ del título lo quita la cabecera. --}}
@extends('layouts.legacy')

@section('title', $title)

@section('menu', $menu ?? 'base')

@section('css')
<meta http-equiv="Refresh" content="{{ $seconds ?? 2 }}; URL={{ $refresh }}">
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".{{ $ac ?? 'ac2' }}").accordion('option', 'active', 0);
});
</script>
@endsection

@section('content')
<x-ui.page-header :title="preg_replace('/^■/u', '', $heading)" />

<x-ui.card>
<div @class(['flex flex-col items-center gap-3 py-6 text-center' => $class === 'center', 'flex items-center gap-3' => $class !== 'center', $class])>
<img src="../../img/loading.gif" alt="{{ $message }}" />
<p class="m-0 font-bold">{{ $message }}</p>
</div>
</x-ui.card>
@endsection
