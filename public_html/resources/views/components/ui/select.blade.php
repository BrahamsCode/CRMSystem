{{--
    Desplegable. <x-ui.select name="shop" label="店舗" :options="$shops" :selected="$shopCd" placeholder="選択してください" />
    options: [valor => texto]; o las <option> en el slot. Con label pinta el x-ui.field.
--}}
@props(['name' => null, 'id' => null, 'label' => null, 'help' => null, 'error' => null, 'options' => [], 'selected' => null, 'placeholder' => null, 'required' => false, 'invalid' => false])
@php
    $id ??= $name;
    $error ??= ($name && isset($errors)) ? $errors->first($name) : null;
    $control = $attributes->merge(['class' => 'ui-select'])->merge(array_filter([
        'name' => $name, 'id' => $id,
        'aria-invalid' => ($invalid || $error) ? 'true' : null,
        'aria-describedby' => $error ? $id . '-error' : ($help ? $id . '-help' : null),
        'aria-required' => $required ? 'true' : null, // sin required nativo: valida el servidor (mensajes del legacy)
    ], fn ($v) => $v !== null));
@endphp
@if ($label)<x-ui.field :label="$label" :for="$id" :help="$help" :error="$error" :required="$required">@endif
<select {{ $control }}>
@if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
@foreach ($options as $value => $text)
<option value="{{ $value }}"@selected((string) $selected === (string) $value)>{{ $text }}</option>
@endforeach
{{ $slot }}
</select>
@if ($label)</x-ui.field>@endif
