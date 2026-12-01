{{--
    Diálogo (Alpine). <x-ui.modal name="shop-select" title="店舗選択"> … <x-slot:footer>…</x-slot:footer> </x-ui.modal>
    Abrir: $dispatch('open-modal', 'shop-select') o window.dispatchEvent(new CustomEvent('open-modal', {detail: 'shop-select'})).
    Cerrar: Esc, el fondo, la ✕ o $dispatch('close-modal', 'shop-select'). size: md | lg. show: abierto al cargar.
--}}
@props(['name', 'title' => null, 'size' => 'md', 'show' => false])
<div x-data="{ open: @js((bool) $show) }"
     x-on:open-modal.window="if ($event.detail === @js($name)) { open = true; $nextTick(() => $refs.panel.focus()) }"
     x-on:close-modal.window="if ($event.detail === @js($name)) open = false"
     x-on:keydown.escape.window="open = false">
<div class="ui-modal" x-show="open" x-transition.opacity.duration.150ms x-cloak role="dialog" aria-modal="true"@if ($title) aria-labelledby="modal-{{ $name }}-title"@endif>
<div class="ui-modal__backdrop" @click="open = false"></div>
<div {{ $attributes->merge(['class' => 'ui-modal__panel' . ($size === 'lg' ? ' ui-modal__panel--lg' : '')]) }} x-ref="panel" tabindex="-1">
<div class="ui-modal__head">
<h2 class="ui-modal__title" id="modal-{{ $name }}-title">{{ $title }}</h2>
<button type="button" class="ui-btn ui-btn--ghost ui-btn--icon" @click="open = false" aria-label="閉じる"><x-ui.icon name="x" :size="18" /></button>
</div>
<div class="ui-modal__body">{{ $slot }}</div>
@isset($footer)<div class="ui-modal__foot">{{ $footer }}</div>@endisset
</div>
</div>
</div>
