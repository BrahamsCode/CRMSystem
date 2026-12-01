{{--
    Encabezado de columna, ordenable si lleva href. <x-ui.th :href="$url" :direction="$sort === 'name' ? $dir : null">氏名</x-ui.th>
    direction: 'asc' | 'desc' | null (▲▼). numeric: alinea a la derecha.
--}}
@props(['href' => null, 'direction' => null, 'numeric' => false])
<th {{ $attributes->merge(['class' => $numeric ? 'is-num' : '']) }} scope="col"@if ($direction) aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}"@endif>
@if ($href)
<a class="ui-sort" href="{{ $href }}"@if ($direction) aria-sort="{{ $direction }}"@endif>{{ $slot }}<x-ui.icon :name="$direction === 'asc' ? 'arrow-up' : ($direction === 'desc' ? 'arrow-down' : 'chevrons-up-down')" :size="14" /></a>
@else
{{ $slot }}
@endif
</th>
