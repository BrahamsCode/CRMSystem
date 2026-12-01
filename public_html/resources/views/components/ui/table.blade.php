{{--
    Tabla con contenedor de scroll, cabecera fija y estado vacío.
    <x-ui.table empty="該当する顧客はいません">
        <x-slot:head><tr><x-ui.th sort="name" :current="$sort" :href="…">氏名</x-ui.th><th class="is-num">来店数</th></tr></x-slot:head>
        @foreach ($rows as $r)<tr>…</tr>@endforeach
    </x-ui.table>
    scroll: limita la altura (70vh) para que la cabecera quede fija dentro de la tarjeta. Sin filas (slot vacío) pinta x-ui.empty.
--}}
@props(['empty' => 'データがありません', 'emptyDescription' => null, 'scroll' => false, 'caption' => null])
<div {{ $attributes->merge(['class' => 'ui-table-wrap' . ($scroll ? ' ui-table-wrap--scroll' : '')]) }}>
@if (trim((string) $slot) === '')
<x-ui.empty icon="inbox" :title="$empty" :description="$emptyDescription" />
@else
<table class="ui-table">
@if ($caption)<caption class="sr-only">{{ $caption }}</caption>@endif
@isset($head)<thead>{{ $head }}</thead>@endisset
<tbody>{{ $slot }}</tbody>
@isset($foot)<tfoot>{{ $foot }}</tfoot>@endisset
</table>
@endif
</div>
