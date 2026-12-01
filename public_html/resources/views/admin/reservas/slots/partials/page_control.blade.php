{{--
    Legacy: system/category1/inc/page_control.php (solo el HTML de $page_control) en el 予約者一覧 de yoyaku_uketsuke_day.php.
    Variables: $paginator (LengthAwarePaginator: página, total y kensu = perPage),
               $params (parámetros de la petición sin page/kensu, como el $search_str del legacy).
    UI moderna (S4 en préstamo de S2): misma lógica (戻る / ±2 / 次へ) con el marcado de nav.ui-pager.
--}}
@php
    $page = $paginator->currentPage();
    $maxpage = $paginator->lastPage();
    $kensu = $paginator->perPage();
    $pageUrl = fn ($p) => route('admin.reservas.slots.edit', array_merge(['page' => $p], $params, ['kensu' => $kensu]));
@endphp
@if (($page != 1 && $kensu < $paginator->total()) || $maxpage > 1)
<nav class="ui-pager" aria-label="ページ">
@if ($page != 1 && $kensu < $paginator->total())<a href="{{ $pageUrl($page - 1) }}" rel="prev"><x-ui.icon name="chevron-left" :size="16" />戻る</a>@endif
@if ($maxpage > 1)
@for ($l = max(1, $page - 2); $l <= min($maxpage, $page + 2); $l++)
@if ($l == $page)<span aria-current="page">{{ $l }}</span>@else<a href="{{ $pageUrl($l) }}">{{ $l }}</a>@endif
@endfor
@endif
@if ($page < $maxpage)<a href="{{ $pageUrl($page + 1) }}" rel="next">次へ<x-ui.icon name="chevron-right" :size="16" /></a>@endif
</nav>
@endif
