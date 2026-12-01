{{-- Casilla con su etiqueta. <x-ui.checkbox name="flg[]" value="1" label="メール配信" :checked="$on" /> --}}
@props(['name' => null, 'value' => '1', 'label' => null, 'checked' => false, 'id' => null])
<label class="ui-check">
<input type="checkbox" {{ $attributes->merge(array_filter(['name' => $name, 'value' => $value, 'id' => $id], fn ($v) => $v !== null)) }} @checked($checked) />
<span>{{ $label ?? $slot }}</span>
</label>
