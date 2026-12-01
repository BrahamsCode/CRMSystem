{{-- Selectores 年/月/日 de kintai (años 1990…el actual, meses y días a 2 cifras).
     Variables: $yy, $mm, $dd (int) --}}
<span class="inline-flex flex-wrap items-center gap-2">
<span class="inline-flex items-center gap-1"><select id="yy" name="yy" class="ui-select w-auto" aria-label="年">
@for ($i = 1990; $i <= (int) now(\App\Services\Operaciones\LegacyMonth::TIMEZONE)->format('Y'); $i++)
<option value="{{ $i }}"@if ($yy === $i) selected="selected"@endif>{{ $i }}</option>
@endfor
</select>年</span>

<span class="inline-flex items-center gap-1"><select id="mm" name="mm" class="ui-select w-auto" aria-label="月">
@for ($i = 1; $i <= 12; $i++)
<option value="{{ sprintf('%02d', $i) }}"@if ($mm === $i) selected="selected"@endif>{{ sprintf('%02d', $i) }}</option>
@endfor
</select>月</span>

<span class="inline-flex items-center gap-1"><select id="dd" name="dd" class="ui-select w-auto" aria-label="日">
@for ($i = 1; $i <= 31; $i++)
<option value="{{ sprintf('%02d', $i) }}"@if ($dd === $i) selected="selected"@endif>{{ sprintf('%02d', $i) }}</option>
@endfor
</select>日</span>
</span>
