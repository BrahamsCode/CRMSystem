{{-- Texto largo. <x-ui.textarea name="memo" label="メモ" rows="5">{{ old('memo', $memo) }}</x-ui.textarea> --}}
@props(['name' => null, 'id' => null, 'label' => null, 'help' => null, 'error' => null, 'required' => false, 'invalid' => false])
@php
    $id ??= $name;
    $error ??= ($name && isset($errors)) ? $errors->first($name) : null;
    $control = $attributes->merge(['class' => 'ui-textarea'])->merge(array_filter([
        'name' => $name, 'id' => $id,
        'aria-invalid' => ($invalid || $error) ? 'true' : null,
        'aria-describedby' => $error ? $id . '-error' : ($help ? $id . '-help' : null),
        'aria-required' => $required ? 'true' : null, // sin required nativo: valida el servidor (mensajes del legacy)
    ], fn ($v) => $v !== null));
@endphp
@if ($label)
<x-ui.field :label="$label" :for="$id" :help="$help" :error="$error" :required="$required"><textarea {{ $control }}>{{ $slot }}</textarea></x-ui.field>
@else
<textarea {{ $control }}>{{ $slot }}</textarea>
@endif
