{{-- Opción única con su etiqueta. <x-ui.radio name="sex" value="女性" label="女性" :checked="$sex === '女性'" /> --}}
@props(['name' => null, 'value' => null, 'label' => null, 'checked' => false, 'id' => null])
<label class="ui-check">
<input type="radio" {{ $attributes->merge(array_filter(['name' => $name, 'value' => $value, 'id' => $id], fn ($v) => $v !== null)) }} @checked($checked) />
<span>{{ $label ?? $slot }}</span>
</label>
