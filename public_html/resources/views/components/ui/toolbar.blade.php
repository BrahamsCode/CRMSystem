{{--
    Barra de filtros y acciones (encima de una lista). Los campos van en el slot (x-ui.input/x-ui.select con label) y
    los botones en <x-slot:actions>. Para filtros que se envían, envolver en el <form> de la pantalla.
--}}
<div {{ $attributes->merge(['class' => 'ui-toolbar']) }} role="search">
{{ $slot }}
@isset($actions)<div class="ui-toolbar__actions">{{ $actions }}</div>@endisset
</div>
