{{--
    Legacy: filas 開始時間 / 終了時間 / 休憩・外出時間 / 最大受付人数 de yoyaku_uketsuke_day.php y yoyaku_multi_uketsuke_day.php.
    Variables:
      $config  ?ReservationConfig  tb_yoyaku_config de la tienda (start_time/end_time 'HH:MM'); null = sin 予約設定
      $start   ?array              ['HH', 'MM'] del inicio de la franja que se edita (null en el alta)
      $end     ?array              ['HH', 'MM'] del fin (la hora pasa de 23 si termina después de medianoche)
      $isNew   bool                alta ($_REQUEST['cd'] == ''): preselecciona el horario de la tienda
      $people  ?int                最大受付人数 guardado (1 por defecto)
    UI moderna (S4 en préstamo de S2): x-ui.field en vez de filas de tabla; mismos names, #shop_start_time/#shop_end_time y
    #selectBreakTime, donde addBreakTime() (partials/form_js) añade las filas .timeSelect.
--}}
@php
    $startWorkTime = $config ? explode(':', (string) $config->start_time) : null;
    $endWorkTime = $config ? explode(':', (string) $config->end_time) : null;
    $hourFrom = (int) ($startWorkTime[0] ?? 0);
    $hourTo = (int) ($endWorkTime[0] ?? 0);
    // Comparación suelta del legacy ('09' == 9)
    $same = fn ($a, $b) => $a !== null && $b !== null && $a !== '' && $b !== '' && (int) $a === (int) $b;
@endphp
<div class="grid gap-x-5 sm:grid-cols-2">
<x-ui.field label="開始時間" for="start_hour">
	<div class="flex flex-wrap items-center gap-2">
		<select name="start_hour" id="start_hour" class="ui-select w-auto">
@for ($i = $hourFrom; $i <= $hourTo; $i++)
@php $dispI = sprintf('%02d', $i); @endphp
<option value="{{ $dispI }}"{{ (($isNew && $same($dispI, $startWorkTime[0] ?? null)) || $same($start[0] ?? null, $dispI)) ? ' selected' : '' }}>{{ $dispI }}</option>
@endfor
		</select>時
		<select name="start_min" class="ui-select w-auto" aria-label="開始時間 (分)">
@for ($i = 0; $i < 2; $i++)
@php $dispI = sprintf('%02d', $i * 30); @endphp
<option value="{{ $dispI }}"{{ (($isNew && $same($dispI, $startWorkTime[1] ?? null)) || $same($start[1] ?? null, $dispI)) ? ' selected' : '' }}>{{ $dispI }}</option>
@endfor
		</select>分
	</div>
	<input type="hidden" id="shop_start_time" value="{{ $config?->start_time }}" />
</x-ui.field>

<x-ui.field label="終了時間" for="end_hour">
	<div class="flex flex-wrap items-center gap-2">
		<select name="end_hour" id="end_hour" class="ui-select w-auto">
@for ($i = $hourFrom; $i <= $hourTo; $i++)
@php $dispI = sprintf('%02d', $i); @endphp
<option value="{{ $dispI }}"{{ (($isNew && $same($dispI, $endWorkTime[0] ?? null)) || $same($end[0] ?? null, $dispI)) ? ' selected' : '' }}>{{ $dispI }}</option>
@endfor
		</select>時
		<select name="end_min" class="ui-select w-auto" aria-label="終了時間 (分)">
@for ($i = 0; $i < 2; $i++)
@php $dispI = sprintf('%02d', $i * 30); @endphp
<option value="{{ $dispI }}"{{ (($isNew && $same($dispI, $endWorkTime[1] ?? null)) || $same($end[1] ?? null, $dispI)) ? ' selected' : '' }}>{{ $dispI }}</option>
@endfor
		</select>分
	</div>
	<input type="hidden" id="shop_end_time" value="{{ $config?->end_time }}" />
</x-ui.field>
</div>

<x-ui.field label="休憩・外出時間">
	<div id="selectBreakTime" class="flex flex-col items-start gap-2">
		<x-ui.button size="sm" icon="plus" onclick="addBreakTime('','');">休憩・外出時間を追加</x-ui.button>
	</div>
</x-ui.field>

<x-ui.field label="最大受付人数" for="people">
	<div class="flex items-center gap-2"><input type="text" name="people" id="people" class="ui-input max-w-24" inputmode="numeric" value="{{ old('people', $people ?: 1) }}" />人</div>
</x-ui.field>
