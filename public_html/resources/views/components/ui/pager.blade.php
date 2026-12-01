{{--
    Paginador. <x-ui.pager :paginator="$customers" />  (LengthAwarePaginator de Laravel)
    o sin Laravel: <x-ui.pager :page="$page" :last="$maxpage" :url="fn ($p) => $base . '&page=' . $p" />
    Muestra la primera, la última y 2 a cada lado de la actual.
--}}
@props(['paginator' => null, 'page' => 1, 'last' => 1, 'url' => null, 'window' => 2])
@php
    if ($paginator) {
        $page = $paginator->currentPage();
        $last = $paginator->lastPage();
        $url = fn ($p) => $paginator->url($p);
    }
    $page = max(1, (int) $page);
    $last = max(1, (int) $last);
    $pages = collect(range(1, $last))->filter(fn ($p) => $p === 1 || $p === $last || abs($p - $page) <= $window)->values();
@endphp
@if ($last > 1)
<nav {{ $attributes->merge(['class' => 'ui-pager']) }} aria-label="ページ">
@if ($page > 1)<a href="{{ $url($page - 1) }}" rel="prev"><x-ui.icon name="chevron-left" :size="16" />前へ</a>@else<span class="is-disabled"><x-ui.icon name="chevron-left" :size="16" />前へ</span>@endif
@foreach ($pages as $i => $p)
@if ($i > 0 && $p - $pages[$i - 1] > 1)<span class="is-disabled" aria-hidden="true">…</span>@endif
@if ($p === $page)<span aria-current="page">{{ $p }}</span>@else<a href="{{ $url($p) }}">{{ $p }}</a>@endif
@endforeach
@if ($page < $last)<a href="{{ $url($page + 1) }}" rel="next">次へ<x-ui.icon name="chevron-right" :size="16" /></a>@else<span class="is-disabled">次へ<x-ui.icon name="chevron-right" :size="16" /></span>@endif
</nav>
@endif
