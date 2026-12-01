{{-- Título plegable de un bloque del buscador (antes <legend class="searchLegend"><img icon_plus|minus.gif>…).
     El JS de search_set1 pliega el .searchDiv hermano, marca .is-collapsed y guarda la cookie hideSearchMenu.
     Variables: $menu  clave del bloque ('kihon', 'gps', 'rireki', 'kaikei', 'method', 'custom<cd>')
                $label texto del título
                $hiddenSearchMenus  menús plegados (cookie) --}}
@php $collapsed = in_array($menu, $hiddenSearchMenus ?? []); @endphp
<legend class="searchLegend mb-2 flex cursor-pointer select-none items-center gap-1.5 font-heading text-sm font-semibold text-ink [&.is-collapsed>svg]:-rotate-90{{ $collapsed ? ' is-collapsed' : '' }}"><x-ui.icon name="chevron-down" :size="16" class="text-muted transition-transform" />{{ $label }}</legend>
