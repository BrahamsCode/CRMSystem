{{--
    Botón. <x-ui.button variant="primary" type="submit" icon="check">保存する</x-ui.button>
    Con href pinta un <a>. variant: primary | secondary (por defecto) | danger | ghost; size: sm | md | lg;
    icon / iconRight: nombre de App\Support\Ui\Icons; block: ancho completo; iconOnly: solo icono (con aria-label).
--}}
@props(['variant' => 'secondary', 'size' => 'md', 'href' => null, 'type' => 'button', 'icon' => null, 'iconRight' => null, 'block' => false, 'iconOnly' => false])
@php
    $classes = 'ui-btn'
        . ($variant !== 'secondary' ? ' ui-btn--' . $variant : '')
        . ($size !== 'md' ? ' ui-btn--' . $size : '')
        . ($block ? ' ui-btn--block' : '')
        . ($iconOnly ? ' ui-btn--icon' : '');
    $iconSize = $size === 'sm' ? 15 : 17;
@endphp
@if ($href)
<a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>@if ($icon)<x-ui.icon :name="$icon" :size="$iconSize" />@endif{{ $slot }}@if ($iconRight)<x-ui.icon :name="$iconRight" :size="$iconSize" />@endif</a>
@else
<button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>@if ($icon)<x-ui.icon :name="$icon" :size="$iconSize" />@endif{{ $slot }}@if ($iconRight)<x-ui.icon :name="$iconRight" :size="$iconSize" />@endif</button>
@endif
