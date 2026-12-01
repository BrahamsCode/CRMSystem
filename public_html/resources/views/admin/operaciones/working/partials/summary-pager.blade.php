{{-- Legacy: 表示件数 y ページコントロール de working_list.php / working_total_list.php.
     El legacy armaba los enlaces con ?page= pero nunca leía `page` (sin register_globals): siempre la página 1.
     Aquí la página funciona y conserva la búsqueda de la sesión (se_flg=1&act=up).
     Variables: $part ('kensu' | 'links'), $screen, $kensu, $page, $maxPage, $total
     UI moderna (2026-12-01): 表示件数 con x-ui.field y páginas con el aspecto de x-ui.pager; 戻る/次へ como texto. --}}
@php($url = fn (int $p) => route('admin.operaciones.working.'.$screen, ['page' => $p, 'kensu' => $kensu, 'se_flg' => 1, 'act' => 'up']))
@if ($part === 'kensu')
<x-ui.field label="表示件数" for="kensu_act" class="maxListLength mb-0">
<select name="kensu_act" id="kensu_act" class="selectBox ui-select w-auto" onchange="kensuSet(this)"><option value="{{ $kensu }}" selected>{{ $kensu }}</option>
<option value="" ></option>
@for ($i = 1; $i <= $maxPage; $i++)
<option value="{{ $i * 10 }}" @selected($kensu === $i * 10)>{{ $i * 10 }}</option>
@endfor
</select>
</x-ui.field>
@else
<nav class="ui-pager mb-5" aria-label="ページ">
@if ($page != 1 && $kensu < $total)
<a href="{{ $url($page - 1) }}" rel="prev"><x-ui.icon name="chevron-left" :size="16" />戻る</a>
@endif
@if ($maxPage > 1)
@for ($l = 1; $l <= $maxPage; $l++)
@if ($l === $page)
<span aria-current="page">{{ $l }}</span>
@else
<a href="{{ $url($l) }}">{{ $l }}</a>
@endif
@endfor
@endif
@if ($page < $maxPage)
<a href="{{ $url($page + 1) }}" rel="next">次へ<x-ui.icon name="chevron-right" :size="16" /></a>
@endif
</nav>
@endif
