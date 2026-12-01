{{-- Legacy: system/category1/shukei/shukei_list.php (集計ツール).
     Variables: $links (colección ReportLink visible por rank: cd, url, title, naiyou), $isTablet (bool: roid.popUp),
       $host (esquema y dominio: $system_domain del legacy para roid.popUp).
     title y naiyou se imprimen sin escapar, como el legacy: los escribe solo la configuración del sistema (db_fix.php). --}}
@extends('layouts.legacy')

@section('menu', 'clientes')
@section('title', '集計ツール - ' . $siteName)

@section('js')
<script type="text/javascript" src="/system/js/formToWizard.js"></script>
<script type="text/javascript">
$(document).ready(function() {
	$(".ac1").accordion('option', 'active', 0);
});
</script>
@endsection

@section('content')
<x-ui.card title="集計ツール">

<form method="post" name="form1" id="form1" class="form" action="" onsubmit="return false">

@if ($links->isNotEmpty())
<fieldset class="min-w-0">
<legend class="mb-3 text-sm text-muted">用途を選択してください</legend>

<ul class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
@foreach ($links as $link)
@php
	$popJs = $isTablet
		? "roid.popUp('" . e($host . $link->url) . "');"
		: "window.open('" . e($link->url) . "', 'popShukei" . $link->cd . "', 'menubar=no, toolbar=no, scrollbars=yes');";
@endphp
	<li class="min-w-0">
		<a href="javascript:void(0)" onclick="{!! $popJs !!}" class="block h-full rounded-card border border-line bg-surface p-4 transition-colors hover:border-accent hover:bg-accent-soft">
		<span class="block font-heading font-semibold text-accent-fg">{!! $link->title !!}</span>
		<span class="mt-1 block text-sm text-muted">{!! $link->naiyou !!}</span>
		</a>
	</li>
@endforeach
</ul>
</fieldset>
@else
<x-ui.empty icon="inbox" title="該当データがありません。" />
@endif

</form>
</x-ui.card>
@endsection
