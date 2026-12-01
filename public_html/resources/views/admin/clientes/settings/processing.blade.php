{{-- Legacy: system/category1/customer/form_config_register.php, search_cate_{new,update,delete}_up.php y
     search_form_{new,update,delete}_up.php: pantalla intermedia 「登録中です。」/「削除中です。」 que vuelve a la lista
     con <meta http-equiv="Refresh" content="2; URL=…">.
     Variables:
       $title        <title> completo
       $heading      texto del h2Title (con ■)
       $message      '登録中です。' | '削除中です。'
       $redirectUrl  URL de vuelta (lista)
       $navLinks     (opcional) [[url, texto], …]: enlaces 新規追加 / 登録一覧 de encima de .contents
       $refresh      (opcional) segundos del Refresh (por defecto 2)
     UI moderna (S4 en préstamo de S2): la tarjeta de admin.clientes.partials.processing-card (título sin ■). --}}
@extends('layouts.legacy')

@section('menu', 'clientes')
@section('title', $title)

@section('css')
<meta http-equiv="Refresh" content="{{ $refresh ?? 2 }}; URL={{ $redirectUrl }}">
@endsection

@section('content')
@if (! empty($navLinks))
<nav class="mb-4 flex flex-wrap gap-2 text-sm" aria-label="{{ preg_replace('/^■\s*/u', '', $heading) }}">
@foreach ($navLinks as [$url, $text])<a href="{{ $url }}" class="ui-btn ui-btn--ghost ui-btn--sm">{{ $text }}</a>@endforeach
</nav>
@endif

@include('admin.clientes.partials.processing-card', ['title' => preg_replace('/^■\s*/u', '', $heading), 'message' => $message])
@endsection
