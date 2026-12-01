{{-- Legacy: system/category5/staff/inc/search_set1.php. Tres campos por fila; cada uno con su hidden
     <campo>_type que interpreta App\Services\Operaciones\StaffSearch.
     Diferencia con el legacy: los campos de texto conservan el valor buscado (el legacy los dejaba vacíos
     por una variable sin asignar).
     UI moderna (2026-12-01): rejilla de x-ui.field (antes una tabla de 3 columnas de th); mismos nombres y _type.
     Variables: $fields, $words, $shops, $belongposts --}}
@php
    $word = fn (string $key) => (string) ($words[$key] ?? '');
    $year = (int) date('Y');
    $numOptions = function (int $min, int $max): string {
        $html = '';
        for ($i = $min; $i <= $max; $i++) {
            $num = $i < 10 ? '0'.$i : (string) $i;
            $html .= "<option value=\"{$num}\">{$num}</option>\n";
        }

        return $html;
    };
    $selectOptions = fn (string $key, array $values) => collect($values)
        ->map(fn ($v) => '<option'.($word($key) === $v ? ' selected' : '').'>'.e($v).'</option>')->implode("\n");
@endphp
<fieldset class="m-0 border-0 p-0">
<legend class="ui-field__label mb-3">スタッフ情報項目</legend>

<div class="ui-grid">
@foreach ($fields as $field)
@php($key = $field->tb_koumoku)
	<div class="ui-field">
@switch($field->tb_koumoku_name)
@case('登録店舗')
@if ($shops->count() > 1)
		<span class="ui-field__label">{{ $field->tb_koumoku_name }}</span>
@can('nucleo.master')
		<select size="1" name="{{ $key }}" class="ui-select" aria-label="{{ $field->tb_koumoku_name }}">
@if ($word($key) !== '' && ($saved = $shops->firstWhere('cd', (int) $word($key))))
		<option value="{{ $saved->cd }}">{!! e($saved->kaishamei, false) !!}</option>
@endif
		<option value="">選択して下さい</option>
@foreach ($shops as $shop)
		<option value="{{ $shop->cd }}">{!! e($shop->kaishamei, false) !!}</option>
@endforeach
		</select>
@else
		{!! e(auth('admin')->user()->shop?->kaishamei, false) !!}
		<input type="hidden" name="{{ $key }}" id="{{ $key }}" value="{{ session('shop_cd') }}" />
@endcan
@endif
<input type="hidden" name="{{ $key }}_type" value="xxx">
@break

@case('年齢')
		<span class="ui-field__label">{{ $field->tb_koumoku_name }}</span>
			<span class="flex flex-wrap items-center gap-2"><input type="text" size="5" name="{{ $key }}" id="{{ $key }}" class="input3S" value="{{ $word($key) }}" aria-label="{{ $field->tb_koumoku_name }}（から）" />歳 ～
			<input type="text" size="5" name="{{ $key }}2" id="{{ $key }}2" class="input3S" value="{{ $word($key.'2') }}" aria-label="{{ $field->tb_koumoku_name }}（まで）" />歳</span>
<input type="hidden" name="{{ $key }}_type" value="between">
@break

@case('都道府県')
		<span class="ui-field__label">{{ $field->tb_koumoku_name }}</span>
		<select size="1" name="{{ $key }}" class="selectBox ui-select" aria-label="{{ $field->tb_koumoku_name }}">
@if ($word($key) !== '')
		<option value="{{ $word($key) }}">{{ $word($key) }}</option>
@endif
		<option value=""></option>
@foreach (config('crm.prefectures') as $pref)
		<option value="{{ $pref }}">{{ $pref }}</option>
@endforeach
		</select>
<input type="hidden" name="{{ $key }}_type" value="xxx">
@break

@case('個人・法人')
		<span class="ui-field__label">{{ $field->tb_koumoku_name }}</span>
		<select name="{{ $key }}" class="ui-select" aria-label="{{ $field->tb_koumoku_name }}">
		<option value="">選択して下さい</option>
		{!! $selectOptions($key, ['個人', '法人']) !!}
		</select>
<input type="hidden" name="{{ $key }}_type" value="xxx">
@break

@case('性別')
		<span class="ui-field__label">{{ $field->tb_koumoku_name }}</span>
		<select name="{{ $key }}" class="ui-select" aria-label="{{ $field->tb_koumoku_name }}">
		<option value="">選択して下さい</option>
		{!! $selectOptions($key, ['男性', '女性']) !!}
		</select>
<input type="hidden" name="{{ $key }}_type" value="xxx">
@break

@case('生年月日')
<span class="ui-field__label">{{ $field->tb_koumoku_name }}(生まれ月)</span>
		<select name="{{ $key }}" class="ui-select" aria-label="{{ $field->tb_koumoku_name }}">
		<option value="">選択して下さい</option>
@for ($m = 1; $m <= 12; $m++)
@php($month = sprintf('%02d', $m))
		<option @selected($word($key) === "/{$month}/") value="/{{ $month }}/">{{ $month }}月</option>
@endfor
		</select>
<input type="hidden" name="{{ $key }}_type" value="xxx">
@break

@case('血液型')
		<span class="ui-field__label">{{ $field->tb_koumoku_name }}</span>
		<select name="{{ $key }}" class="ui-select" aria-label="{{ $field->tb_koumoku_name }}">
		<option value="">選択して下さい</option>
		{!! $selectOptions($key, ['A', 'B', 'O', 'AB']) !!}
		</select>
<input type="hidden" name="{{ $key }}_type" value="xxx">
@break

@case('所属部署')
		<span class="ui-field__label">{{ $field->tb_koumoku_name }}</span>
		<select name="{{ $key }}" id="{{ $key }}" class="selectBox ui-select" aria-label="{{ $field->tb_koumoku_name }}">
		@include('admin.operaciones.partials.options', ['placeholder' => '▼所属部署選択', 'options' => $belongposts, 'selected' => $word($key)])
		</select>
<input type="hidden" name="{{ $key }}_type" value="xxx">
@break

@case('登録区分')
		<span class="ui-field__label">{{ $field->tb_koumoku_name }}</span>
		<select name="{{ $key }}" class="ui-select" aria-label="{{ $field->tb_koumoku_name }}">
		<option value="">選択して下さい</option>
		<option @selected(in_array($word($key), ['1', ''], true)) value="1">登録済</option>
		<option @selected($word($key) === '9') value="9">削除済</option>
		</select>
<input type="hidden" name="{{ $key }}_type" value="xxx">
@break

@case('入社日')
@case('退社日')
		<span class="ui-field__label">{{ $field->tb_koumoku_name }}</span>
<span class="flex flex-wrap gap-4"><label><input type="radio" name="{{ $key }}" value="0" @checked($word($key) !== '1')> 指定しない</label>
<label><input type="radio" name="{{ $key }}" value="1" @checked($word($key) === '1')> 指定する</label></span>
<span class="flex flex-wrap items-center gap-1">
@foreach (['' => '', '_to' => '<span class="w-full">～</span>'] as $suffix => $before)
{!! $before !!}
@foreach ([['_year', $year - 60, $year, '年'], ['_month', 1, 12, '月'], ['_day', 1, 31, '日']] as [$part, $min, $max, $unit])
<select name="{{ $key.$part.$suffix }}" class="ui-select w-auto" aria-label="{{ $field->tb_koumoku_name }}{{ $unit }}">
@if ($word($key.$part.$suffix) !== '')<option>{{ $word($key.$part.$suffix) }}</option>@endif
<option value=""></option>
{!! $numOptions($min, $max) !!}
</select>{{ $unit }}
@endforeach
@endforeach
</span>
<input type="hidden" name="{{ $key }}_type" value="date_hiduke">
@break

@default
		<span class="ui-field__label">{{ $field->tb_koumoku_name }}</span>
			<input type="text" name="{{ $key }}" value="{{ $word($key) }}" class="inputM ui-input" aria-label="{{ $field->tb_koumoku_name }}" />
<input type="hidden" name="{{ $key }}_type" value="xxx">
@endswitch
	</div>
@endforeach
</div>
</fieldset>
<!--基本情報table end-->
