{{--
    Enlaces de system/category1/inc/page_control.php ($page_control): 戻る, números (página ±2) y 次へ,
    con el estilo de x-ui.pager. Pinta el <nav class="ui-pager"> completo (antes, los <li> de <ul class="btnBox2">).
    Recibe: $pager (LegacyPageControl::paginate) y $pageUrl (URL de la lista sin query).
--}}
@if ($pager['total'] > 0 && (($pager['page'] != 1 && $pager['kensu'] < $pager['total']) || $pager['maxPage'] > 1))
<nav class="ui-pager" aria-label="ページ">
@if ($pager['page'] != 1 && $pager['kensu'] < $pager['total'])
<a href="{{ $pageUrl }}?page={{ $pager['page'] - 1 }}&kensu={{ $pager['kensu'] }}" rel="prev"><x-ui.icon name="chevron-left" :size="16" />戻る</a>
@endif
@if ($pager['maxPage'] > 1)
@for ($l = max(1, $pager['page'] - 2); $l <= min($pager['maxPage'], $pager['page'] + 2); $l++)
@if ($l == $pager['page'])
<span aria-current="page">{{ $l }}</span>
@else
<a href="{{ $pageUrl }}?page={{ $l }}&kensu={{ $pager['kensu'] }}">{{ $l }}</a>
@endif
@endfor
@endif
@if ($pager['page'] < $pager['maxPage'])
<a href="{{ $pageUrl }}?page={{ $pager['page'] + 1 }}&kensu={{ $pager['kensu'] }}" rel="next">次へ<x-ui.icon name="chevron-right" :size="16" /></a>
@endif
</nav>
@endif
