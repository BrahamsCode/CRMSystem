{{-- Legacy: ページコントロール de work_list.php / work_list2.php / ng_work_list.php (<ul class="btnBox2">).
     UI moderna (2026-12-01): mismo juego de páginas que el legacy (WorkingController::pager()) con el aspecto de x-ui.pager;
     戻る/次へ como texto en lugar de los GIF.
     Variables: $pager (lista de [tipo prev|now|num|next, página]), $routeName (ruta de la lista), $params (parámetros que conservan los enlaces) --}}
@if ($pager)
<nav class="ui-pager" aria-label="ページ">
@foreach ($pager as [$type, $n])
@php($href = route($routeName, ['page' => $n] + $params))
@if ($type === 'prev')
<a href="{{ $href }}" rel="prev"><x-ui.icon name="chevron-left" :size="16" />戻る</a>
@elseif ($type === 'now')
<span aria-current="page">{{ $n }}</span>
@elseif ($type === 'num')
<a href="{{ $href }}">{{ $n }}</a>
@else
<a href="{{ $href }}" rel="next">次へ<x-ui.icon name="chevron-right" :size="16" /></a>
@endif
@endforeach
</nav>
@endif
