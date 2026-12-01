{{--
    Campo: label, control (slot), ayuda y error.
    <x-ui.field label="氏名" for="name" required help="…" :error="$check->text('name')"> <input …> </x-ui.field>
    Sin :error toma el de $errors para «for».
--}}
@props(['label' => null, 'for' => null, 'help' => null, 'error' => null, 'required' => false, 'inline' => false])
@php
    $error ??= ($for && isset($errors)) ? $errors->first($for) : null;
@endphp
<div {{ $attributes->merge(['class' => 'ui-field' . ($inline ? ' ui-field--inline' : '')]) }}>
@if ($label)<label class="ui-field__label"@if ($for) for="{{ $for }}"@endif>{{ $label }}@if ($required)<span class="ui-field__req">必須</span>@endif</label>@endif
{{ $slot }}
@if ($error)<p class="ui-field__error"@if ($for) id="{{ $for }}-error"@endif role="alert"><x-ui.icon name="alert" :size="14" />{{ $error }}</p>
@elseif ($help)<p class="ui-field__help"@if ($for) id="{{ $for }}-help"@endif>{{ $help }}</p>@endif
</div>
