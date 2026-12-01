{{-- Legacy: system/category5/staff/form_config.php + system/inc/staff_check_select.php (スタッフ検索項目設定).
     Mismo HTML (5 campos por fila, ■ verde = 検索条件項目, ■ amarillo = CSV出力項目) y mismos nombres de
     campo que espera form_config_register.php: item_cd{n} (cd de tb_koumoku), item_cd3_{n} (mail_mag_select),
     item_cd4_{n} (koumoku_select), item_max_no.
     Corregido: la casilla de búsqueda de スタッフID se pintaba con koumoku_select (salía siempre marcada);
     aquí usa mail_mag_select como el resto.
     Variables:
       $fields   filas de tb_koumoku con tb_name = 'tb_staff', ordenadas por cd
       $siteName nombre del sitio para el <title>
     UI moderna (2026-12-01): una casilla por campo en rejilla (.op-fields) en lugar de la tabla de 5 campos por fila;
     ■ verde/amarillo con tokens; mismos nombres (item_cd<n>, item_cd3_<n>, item_cd4_<n>) y casos 必須. --}}
@extends('layouts.legacy')

@section('menu', 'operaciones')

@section('title', 'スタッフ検索項目設定 - '.($siteName ?? ''))

@section('content')
@php
    $checked = fn ($value) => (int) $value === 1 ? ' checked="checked"' : '';
    $max = $fields->count();
@endphp
<x-ui.page-header title="スタッフ検索項目設定" />

<form method="post" name="form1" id="form1" class="form" action="{{ route('admin.operaciones.staff-fields.update') }}">
@csrf
@method('PUT')

<x-ui.card title="スタッフ情報">
<p class="mb-4 flex flex-wrap gap-4 text-sm"><span><span class="op-opt__mark op-opt--search">■</span>…検索条件項目</span><span><span class="op-opt__mark op-opt--csv">■</span>…CSV出力項目</span></p>
<div class="op-fields">
@foreach ($fields as $field)
@php($no = $loop->iteration)
<div class="op-fields__item">
<span class="op-fields__name">{{ $field->tb_koumoku_name }}</span>
<span class="op-fields__opts">
@if ($field->tb_koumoku_name === 'メールアドレス1')
<span class="op-opt op-opt--search">必須<input type="hidden" name="item_cd3_{{ $no }}" value="1" />
<input type="hidden" name="item_cd{{ $no }}" id="item_cd{{ $no }}" value="{{ $field->cd }}" /></span>
<label class="op-opt op-opt--csv"><input type="checkbox" name="item_cd4_{{ $no }}" id="item_cd4_{{ $no }}" value="1"{!! $checked($field->koumoku_select) !!} aria-label="{{ $field->tb_koumoku_name }} CSV出力項目" /></label>
@elseif ($field->tb_koumoku_name === 'メルマガ区分')
<span class="op-opt op-opt--search"><input type="hidden" name="item_cd3_{{ $no }}" id="item_cd3_{{ $no }}" value="1" />
<input type="hidden" name="item_cd{{ $no }}" id="item_cd{{ $no }}" value="{{ $field->cd }}" /></span>
<label class="op-opt op-opt--csv"><input type="checkbox" name="item_cd4_{{ $no }}" id="item_cd4_{{ $no }}" value="1"{!! $checked($field->koumoku_select) !!} aria-label="{{ $field->tb_koumoku_name }} CSV出力項目" /></label>
@elseif ($field->tb_koumoku_name === 'スタッフID')
<label class="op-opt op-opt--search"><input type="checkbox" name="item_cd3_{{ $no }}" id="item_cd3_{{ $no }}" value="1"{!! $checked($field->mail_mag_select) !!} aria-label="{{ $field->tb_koumoku_name }} 検索条件項目" />
<input type="hidden" name="item_cd{{ $no }}" id="item_cd{{ $no }}" value="{{ $field->cd }}" /></label>
<span class="op-opt op-opt--csv">必須<input type="hidden" name="item_cd4_{{ $no }}" id="item_cd4_{{ $no }}" value="1" /></span>
@else
<label class="op-opt op-opt--search"><input type="checkbox" name="item_cd3_{{ $no }}" id="item_cd3_{{ $no }}" value="1"{!! $checked($field->mail_mag_select) !!} aria-label="{{ $field->tb_koumoku_name }} 検索条件項目" />
<input type="hidden" name="item_cd{{ $no }}" id="item_cd{{ $no }}" value="{{ $field->cd }}" /></label>
<label class="op-opt op-opt--csv"><input type="checkbox" name="item_cd4_{{ $no }}" id="item_cd4_{{ $no }}" value="1"{!! $checked($field->koumoku_select) !!} aria-label="{{ $field->tb_koumoku_name }} CSV出力項目" /></label>
@endif
</span>
</div>
@endforeach
</div>

<x-slot:footer>
<div class="btnBox">
<input type="hidden" name="item_max_no" value="{{ $max }}">
<input type="submit" name="enter" id="enter" class="ui-btn ui-btn--primary" value="この内容で変更する">
</div>
</x-slot:footer>
</x-ui.card>

</form>
@endsection
