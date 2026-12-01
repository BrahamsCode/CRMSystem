{{-- Panel de x-ui.tabs (modo Alpine). <x-ui.tab-panel name="kihon">…</x-ui.tab-panel> --}}
@props(['name'])
<div {{ $attributes }} role="tabpanel" id="panel-{{ $name }}" aria-labelledby="tab-{{ $name }}" x-show="tab === @js((string) $name)" x-cloak>{{ $slot }}</div>
