{{-- Selector de modo de la カードリーダー (felica_mode.php y card_new.php), UI moderna (préstamo S1, P3).
     Mismo contrato: form mode_action con radios felica_mode ocultos; cada opción llama a modeSelect(i), que marca la
     radio i y envía. Las opciones son botones de teclado (role=button, Enter/Espacio).
     Variables: $action (URL del POST), $modes (lista [índice de radio, etiqueta, valor de tb_felica_mode.mode]),
       $radios (lista [valor, etiqueta] de las radios ocultas, en orden), $mode (modo actual), $checked (radio marcada) --}}
<form name="mode_action" id="mode_action" action="{{ $action }}" method="post">
@csrf
<fieldset class="m-0 border-0 p-0">
<legend class="sr-only">モードセレクト</legend>
<ul class="modeSelect crm-modes">
@foreach ($modes as [$index, $label, $value])
<li{!! $mode === $value ? ' class="modeSelected"' : '' !!} onclick="modeSelect({{ $index }})" role="button" tabindex="0" aria-pressed="{{ $mode === $value ? 'true' : 'false' }}" onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); this.click(); }">{{ $label }}</li>
@endforeach
</ul>
<div class="displayNone">
<ul>
@foreach ($radios as $i => [$value, $label])
<li><input type="radio" name="felica_mode" id="felica_mode{{ $i + 1 }}" value="{{ $value }}" @checked($checked === $value)>{{ $label }}</li>
@endforeach
</ul>
<input type="hidden" name="felica_mode_up" value="up">
<input type="submit" value="モード変更">
</div>
</fieldset>
</form>
