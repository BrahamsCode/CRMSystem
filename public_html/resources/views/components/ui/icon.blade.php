{{-- Icono SVG en línea (App\Support\Ui\Icons, trazos de Lucide). <x-ui.icon name="users" :size="18" class="text-muted" /> --}}
@props(['name', 'size' => 20, 'stroke' => null])
{!! \App\Support\Ui\Icons::svg($name, (int) $size, (string) $attributes->get('class', ''), $stroke) !!}
