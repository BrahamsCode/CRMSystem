{{--
    Pestañas. En la página (Alpine): <x-ui.tabs :tabs="['kihon' => '基本情報', 'rireki' => '来店履歴']" active="kihon">
        <x-ui.tab-panel name="kihon">…</x-ui.tab-panel> <x-ui.tab-panel name="rireki">…</x-ui.tab-panel> </x-ui.tabs>
    Como enlaces (una URL por pestaña): :tabs="['kihon' => ['label' => '基本情報', 'href' => $url]]" y active = la clave actual.
--}}
@props(['tabs' => [], 'active' => null])
@php
    $active ??= array_key_first($tabs);
    $links = collect($tabs)->contains(fn ($t) => is_array($t) && isset($t['href']));
@endphp
<div {{ $attributes->merge(['class' => 'ui-tabs']) }} @unless ($links) x-data="{ tab: @js((string) $active) }" @endunless>
<div class="ui-tabs__list" role="tablist">
@foreach ($tabs as $key => $tab)
@php $label = is_array($tab) ? $tab['label'] : $tab; @endphp
@if ($links)
<a class="ui-tabs__tab" role="tab" href="{{ $tab['href'] ?? '#' }}" aria-selected="{{ (string) $key === (string) $active ? 'true' : 'false' }}">{{ $label }}</a>
@else
<button type="button" class="ui-tabs__tab" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}" @click="tab = @js((string) $key)" :aria-selected="(tab === @js((string) $key)).toString()" aria-selected="{{ (string) $key === (string) $active ? 'true' : 'false' }}">{{ $label }}</button>
@endif
@endforeach
</div>
{{ $slot }}
</div>
