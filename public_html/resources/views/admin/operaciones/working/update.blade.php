{{-- Legacy: system/category5/working/work_list_update.php (勤怠情報): guarda y vuelve a la lista del día con un Refresh de 1 s.
     UI moderna (2026-12-01): indicador de carga con CSS en lugar de loading.gif.
     Se quitan ajaxupload-3.5.js y ./js/staff_entry.js, que la página cargaba sin usarlos. Variables: $back (URL de la lista) --}}
@extends('layouts.legacy')

@section('menu', 'operaciones')

@section('title', '勤怠情報 - '.($siteName ?? ''))

@section('css')
<meta http-equiv="Refresh" content="1; URL={{ $back }}">
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac2").accordion('option', 'active', 0);
});
</script>
@endsection

@section('content')
<x-ui.page-header title="勤怠情報" />

<x-ui.card>
<p class="center flex flex-col items-center gap-3 py-8" role="status">
<span class="inline-block size-9 animate-spin rounded-full border-4 border-line border-t-accent" aria-hidden="true"></span>
更新中です。</p>
</x-ui.card>
@endsection
