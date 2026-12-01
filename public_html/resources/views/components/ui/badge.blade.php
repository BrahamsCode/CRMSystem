{{-- Etiqueta de estado. <x-ui.badge variant="success">登録済</x-ui.badge>  variant: neutral | accent | success | warning | danger | info; plain: sin punto --}}
@props(['variant' => 'neutral', 'plain' => false])
<span {{ $attributes->merge(['class' => 'ui-badge' . ($variant !== 'neutral' ? ' ui-badge--' . $variant : '') . ($plain ? ' ui-badge--plain' : '')]) }}>{{ $slot }}</span>
