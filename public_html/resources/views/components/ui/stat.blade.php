{{-- Métrica. <x-ui.stat label="顧客登録数 総計" :value="1234" unit="件" icon="users" hint="…" :href="$url" /> (con href, toda la tarjeta es enlace) --}}
@props(['label', 'value', 'unit' => null, 'icon' => null, 'hint' => null, 'href' => null])
@php $tag = $href ? 'a' : 'div'; @endphp
<{{ $tag }} {{ $attributes->merge(['class' => 'ui-stat']) }}@if ($href) href="{{ $href }}"@endif>
<span class="ui-stat__label">@if ($icon)<x-ui.icon :name="$icon" :size="16" />@endif{{ $label }}</span>
<span class="ui-stat__value">{{ is_numeric($value) ? number_format((float) $value) : $value }}@if ($unit)<span class="ui-stat__unit">{{ $unit }}</span>@endif</span>
@if ($hint)<span class="ui-stat__hint">{{ $hint }}</span>@endif
{{ $slot }}
</{{ $tag }}>
