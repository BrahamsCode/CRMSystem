{{-- 新着情報登録 — legacy: system/category3/digital_signage/digital_signage_register.php (a los 2 s vuelve al listado) --}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', '新着情報登録 - ' . $siteName)

@section('css')
<meta http-equiv="Refresh" content="2; URL={{ route('admin.promocion.news.index') }}">
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac2").accordion('option', 'active', 0);
});
</script>
@endsection

@section('content')
<x-ui.card title="新着情報登録">
<p class="flex flex-col items-center gap-2 py-6 text-muted"><img src="{{ asset('legacy/system/img/loading.gif') }}" alt="登録中です。" />
登録中です。</p>
</x-ui.card>
@endsection
