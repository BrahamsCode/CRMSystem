{{--
    ディスプレイ 新規登録 / 修正 (legacy: display_new.php y display_update.php → display_frm.php).
    El legacy no tiene confirmación: envía, valida y pasa a «登録中です。» (partials/processing).

    Contrato de datos:
      $display   SignageDisplay|null  null (o sin exists) = alta; en edición, la fila de tb_display:
                   cd, name, comment, tb_c7_movie_program_cds (un solo cd: el formulario elige uno)
      $programs  Collection<SignageProgram>  tb_c7_movie_program con disp_flg <> '9', filtrados por tienda,
                   ORDER BY rank (cd, name). El <select> no tiene opción vacía: sin elección se envía el primero.
      $siteName  string        (compartida por el núcleo) nombre del sitio para el <title>
      $errors    ViewErrorBag  name (必須項目です。), comment, tb_c7_movie_program_cds
                               → class="Ng" + <p class="m0">※mensaje</p>
                               (el legacy valida también terminal_type == '0', pero el formulario no lo envía)

    Rutas:
      POST admin.terminales.signage-displays.store          (alta)
      POST admin.terminales.signage-displays.update  {cd}   (edición)
    Campos enviados (los que lee display_register.php): name, comment, tb_c7_movie_program_cds,
      hb_which (solo alta), cd, act.

    El legacy carga /system/js/query-image-preview.js y .css, que no existen en crm2-php8: se omiten.
    UI moderna (paso 1, S4): x-ui.field con el error «※mensaje» y aria-invalid (antes class="Ng"); mismos campos.
--}}
@extends('layouts.legacy')

@php
    $isNew = ! (isset($display) && $display->exists);
    $mode = $isNew ? '新規登録' : '修正';
    $displayCd = $isNew ? '' : $display->cd;
    $field = fn (string $name) => old($name, $isNew ? '' : ($display->{$name} ?? ''));
@endphp

@section('menu', 'terminales')

@section('title', 'ディスプレイ管理 ' . $mode . ' - ' . ($siteName ?? ''))

@section('js')
<script type="text/javascript" src="{{ asset('legacy/system/category7/digital_signage/js/user.js') }}"></script>

<script type="text/javascript" src="{{ asset('legacy/system/js/jquery-1.3.2.min.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/js/jquery-ui-1.7.2.custom.min.js') }}"></script>
<script type="text/javascript">



$(document).ready(function() {

	$(".ac1").accordion('option', 'active', 0);

//	checkSignageFunc();




});
</script>
@endsection

@section('content')
@php
    // Mensaje de error como el legacy («※» + texto del Form Request)
    $err = fn (string $f) => $errors->has($f) ? '※' . $errors->first($f) : null;
@endphp
<div class="cnt-page">
<x-ui.page-header :title="'ディスプレイ管理 ' . $mode">
<x-slot:actions>
@include('admin.terminales.partials.sub-navi', ['family' => 'displays'])
</x-slot:actions>
</x-ui.page-header>

<form method="post" name="form1" id="form1" class="form" action="{{ $isNew ? route('admin.terminales.signage-displays.store') : route('admin.terminales.signage-displays.update', $displayCd) }}" enctype="multipart/form-data">
@csrf
<x-ui.card title="ディスプレイ管理">

<x-ui.field label="端末名" for="name" required :error="$err('name')">
	<input type="text" name="name" id="name" maxlength="100" class="ui-input" value="{{ $field('name') }}"@if ($errors->has('name')) aria-invalid="true"@endif />
</x-ui.field>

<x-ui.field label="メモ" for="comment" :error="$err('comment')">
	<textarea name="comment" id="comment" class="ui-textarea" rows="4"@if ($errors->has('comment')) aria-invalid="true"@endif>{{ $field('comment') }}</textarea>
</x-ui.field>

<x-ui.field label="「放映プログラム」選択" for="tb_c7_movie_program_cds" :error="$err('tb_c7_movie_program_cds')">
<select name="tb_c7_movie_program_cds" id="tb_c7_movie_program_cds" class="ui-select">
@foreach ($programs as $program)
<option value="{{ $program->cd }}"{{ (string) $program->cd === (string) $field('tb_c7_movie_program_cds') ? ' selected' : '' }}>{{ $program->name }}</option>
@endforeach
</select>
</x-ui.field>

@if ($isNew)
<x-ui.field label="追加方法" required>
	<div class="cnt-options">
		<x-ui.radio name="hb_which" value="1" label="先頭に追加" :checked="true" />
		<x-ui.radio name="hb_which" value="0" label="最後に追加" />
	</div>
</x-ui.field>
@endif

<x-slot:footer>
<input type="hidden" name="cd" id="cd" value="{{ $displayCd }}" />
<input type="hidden" name="act" id="act" value="up" />
<x-ui.button variant="primary" type="submit" name="send" id="send" value="この内容で登録する">この内容で登録する</x-ui.button>
</x-slot:footer>
</x-ui.card>
</form>
</div>
@endsection
