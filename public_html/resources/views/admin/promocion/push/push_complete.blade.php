{{-- プッシュ通知 完了 — legacy: system/category3/push/push_complete.php (a los 2 s, $link). UI moderna: x-ui.card + x-ui.empty --}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', 'プッシュ通知 ' . $siteName)

@section('css')
<meta http-equiv="Refresh" content="2; URL={{ $link }}">
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$("{{ $activeAc }}").accordion('option', 'active', 0);
});
</script>
@endsection

@section('content')
<x-ui.card title="プッシュ通知">
<x-ui.empty icon="check-circle" title="完了しました。" />
</x-ui.card>
@endsection
