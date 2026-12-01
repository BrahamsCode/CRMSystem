{{-- Legacy: system/category3/reservation/reserve_new_register.php sin act válido (texto $error del legacy, que nunca se
     llegaba a imprimir: aquí se muestra).
     Variables:
       $siteName  nombre del sitio
       $hidden    campos del formulario que reenvía 「登録内容を修正する」 --}}
@extends('layouts.legacy')

@section('menu', 'promocion')
@section('title', '予約新規登録 - ' . $siteName)

@section('content')
<x-ui.card title="予約新規登録 確認" class="max-w-2xl">
<x-ui.alert variant="danger">エラーが発生しました。<br />大変お手数ですが、再度<a href="{{ route('admin.reservas.simple.customer-search') }}" class="underline">予約新規登録</a>よりお進みください。</x-ui.alert>

<form method="post" action="{{ route('admin.reservas.simple.create') }}" class="mt-4 flex justify-center">
@csrf
<x-ui.button type="submit" name="modoru" id="act" value="登録内容を修正する" icon="pencil">登録内容を修正する</x-ui.button>
@foreach ($hidden as $key => $val)
<input type="hidden" name="{{ $key }}" value="{{ $val }}">
@endforeach
</form>
</x-ui.card>
@endsection
