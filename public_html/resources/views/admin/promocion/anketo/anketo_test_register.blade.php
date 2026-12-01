{{--
	アンケートテスト 送信 — legacy: category3/anketo(2)/anketo_test_register.php («送信中です» y vuelta con ok=ok)
	Variables: $family, $next
--}}
@extends('layouts.legacy')

@section('title', 'アンケートテスト 送信')

@section('css')
<meta http-equiv="Refresh" content="1; URL={{ $next }}">
@endsection

@section('content')
<x-ui.card title="アンケートテスト 送信">
<p class="flex flex-col items-center gap-2 py-6 text-muted"><img src="{{ asset('legacy/system/img/loading.gif') }}" alt="送信中です。" />
送信中です。</p>
</x-ui.card>
@endsection
