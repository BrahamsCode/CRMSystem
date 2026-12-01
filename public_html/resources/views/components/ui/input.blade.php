{{--
    Campo de texto. Con label pinta también el x-ui.field.
    <x-ui.input name="name" label="氏名" :value="old('name', $c->name)" required />
    invalid: marca el error (aria-invalid). El resto de atributos (type, placeholder, maxlength…) pasa al <input>.
--}}
@props(['name' => null, 'id' => null, 'label' => null, 'help' => null, 'error' => null, 'value' => null, 'type' => 'text', 'required' => false, 'invalid' => false])
@php
    $id ??= $name;
    $error ??= ($name && isset($errors)) ? $errors->first($name) : null;
    $control = $attributes->merge(['class' => 'ui-input'])->merge(array_filter([
        'type' => $type, 'value' => $value,
        'name' => $name, 'id' => $id,
        'aria-invalid' => ($invalid || $error) ? 'true' : null,
        'aria-describedby' => $error ? $id . '-error' : ($help ? $id . '-help' : null),
        'aria-required' => $required ? 'true' : null, // sin required nativo: valida el servidor (mensajes del legacy)
    ], fn ($v) => $v !== null));
@endphp
@if ($label)
<x-ui.field :label="$label" :for="$id" :help="$help" :error="$error" :required="$required"><input {{ $control }} /></x-ui.field>
@else
<input {{ $control }} />
@endif
