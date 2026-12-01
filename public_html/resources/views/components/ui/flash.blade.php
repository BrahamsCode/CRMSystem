{{-- Mensajes de la sesión (redirect()->with('status' | 'success' | 'error' | 'warning', '…')) como x-ui.alert. <x-ui.flash /> --}}
@foreach (['success' => 'success', 'status' => 'success', 'warning' => 'warning', 'error' => 'danger'] as $key => $variant)
@if (session($key))
<x-ui.alert :variant="$variant" dismissible {{ $attributes }}>{{ session($key) }}</x-ui.alert>
@endif
@endforeach
