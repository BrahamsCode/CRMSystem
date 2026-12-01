{{-- Aviso. <x-ui.alert variant="danger" title="入力内容を確認してください">…</x-ui.alert>  variant: info | success | warning | danger; dismissible: botón para cerrar --}}
@props(['variant' => 'info', 'title' => null, 'dismissible' => false])
@php
    $icon = ['success' => 'check-circle', 'warning' => 'alert', 'danger' => 'x-circle'][$variant] ?? 'info';
@endphp
<div {{ $attributes->merge(['class' => 'ui-alert ui-alert--' . $variant]) }} role="{{ in_array($variant, ['danger', 'warning'], true) ? 'alert' : 'status' }}" @if ($dismissible) x-data="{ show: true }" x-show="show" @endif>
<x-ui.icon :name="$icon" :size="20" />
<div class="ui-alert__body">@if ($title)<strong class="ui-alert__title">{{ $title }}</strong>@endif{{ $slot }}</div>
@if ($dismissible)<button type="button" class="ui-btn ui-btn--ghost ui-btn--sm ui-alert__close" @click="show = false" aria-label="閉じる"><x-ui.icon name="x" :size="16" /></button>@endif
</div>
