{{--
    Paginación de 端末管理 ($page_control de system/category7/inc/page_control.php), con el estilo de x-ui.pager.
    Pinta el <nav class="ui-pager"> completo (antes solo los <li> dentro de <ul class="btnBox2">).

    Parámetros:
      $paginator   Illuminate\Pagination\LengthAwarePaginator  filas de la página actual (perPage = kensu)
      $baseUrl     string  URL del listado sin query (p. ej. route('admin.terminales.signage-displays.index'))
      $extraQuery  array   (opcional) query adicional. El legacy solo propaga page y kensu
                           (se pierde display_cd al cambiar de página); por defecto [] para igualarlo.

    Reglas del legacy (se conservan):
      - «戻る»: si page != 1 y kensu < total.
      - números: si hay más de una página, desde page-5 hasta page+5; la actual con aria-current.
      - «次へ»: si page < última página.
--}}
@php
    $pcPage = $paginator->currentPage();
    $pcMaxPage = $paginator->lastPage();
    $pcKensu = $paginator->perPage();
    $pcUrl = fn (int $n): string => $baseUrl . '?' . http_build_query(array_merge(['page' => $n, 'kensu' => $pcKensu], $extraQuery ?? []));
    $pcBack = $pcPage != 1 && $pcKensu < $paginator->total();
@endphp
@if ($pcBack || $pcMaxPage > 1)
<nav class="ui-pager" aria-label="ページ">
@if ($pcBack)
<a href="{{ $pcUrl($pcPage - 1) }}" rel="prev"><x-ui.icon name="chevron-left" :size="16" />戻る</a>
@endif
@if ($pcMaxPage > 1)
@for ($pcLink = max(1, $pcPage - 5); $pcLink <= min($pcMaxPage, $pcPage + 5); $pcLink++)
@if ($pcLink == $pcPage)
<span aria-current="page">{{ $pcLink }}</span>
@else
<a href="{{ $pcUrl($pcLink) }}">{{ $pcLink }}</a>
@endif
@endfor
@endif
@if ($pcPage < $pcMaxPage)
<a href="{{ $pcUrl($pcPage + 1) }}" rel="next">次へ<x-ui.icon name="chevron-right" :size="16" /></a>
@endif
</nav>
@endif
