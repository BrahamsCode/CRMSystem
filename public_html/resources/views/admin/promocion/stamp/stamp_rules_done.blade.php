{{-- 登録中です / 削除中です (stamp_rules_register.php, stamp_rules_delete.php): vuelve a la lista al segundo. Variables: $mode, $message, $next --}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', 'スタンプ発行ルール ' . $mode)

@section('css')
<meta http-equiv="Refresh" content="1; URL={{ $next }}">
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac6").accordion('option', 'active', 0);
	window.scroll(0,0);
});
</script>
@endsection

@section('content')
<x-ui.card :title="'スタンプ発行ルール ' . ($mode)">
<p class="flex flex-col items-center gap-2 py-6 text-muted"><img src="{{ asset('legacy/system/img/loading.gif') }}" alt="{{ $message }}" />
{{ $message }}</p>
</x-ui.card>
@endsection
