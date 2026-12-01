{{--
    放映素材 新規登録 / 修正 (legacy: screen_saver_new.php y screen_saver_update.php → screen_saver_frm.php).
    Pantalla sin menú (body blanco): se abre sola o dentro del popup $pop del formulario de 放映プログラム.
    El legacy no tiene confirmación: envía, valida y pasa a «登録中です。» (partials/processing).

    Contrato de datos:
      $material    SignageMaterial|null  null (o sin exists) = alta; en edición, la fila de tb_screensaver:
                     cd, categorize_value_0, title, comment, filetype ('画像ファイル' | 'SWFファイル' | 'FLVファイル'),
                     play_frame_sec,
                     picFlags      array<int,string>  pic_flg partido por '<>' ('1' = 表示する)
                     picExtensions array<int,string>  pic_extension partido por '<>' ('.jpg', '.swf', …)
                     picTexts      array<int,string>  (opcional) pic_text partido por '<>' (alt/title de la miniatura)
      $categories  Collection<string>    categorize_value_0 distintos de tb_screensaver (no vacíos, disp_flg <> '9',
                                         filtrados por tienda), ordenados
      $siteName    string                (compartida por el núcleo) nombre del sitio para el <title>
      $errors      ViewErrorBag          title, comment, filetype → aria-invalid y el error de x-ui.field «※mensaje»
                                         (mensaje del Form Request sin «※», p. ej. 必須項目です。)
    UI moderna (paso 1, S4): mismos campos, ids (#filetype, #pic_forms, #flv_forms, #swf_forms, #send) y valores.

    Old input: tras un error de validación se reutilizan los valores enviados (old()).
    Request leído directamente: tb_display_cd (alta desde el listado: va en un hidden que el legacy no tenía).
    FLV/SWF: pic_up.php guarda su hueco (10 / 20) en la posición 0 de pic_flg y pic_extension, así que
    los hidden pic_extension[10] y [20] llevan la posición 0 (el legacy leía la 10/20 y perdía la extensión).

    Rutas:
      POST admin.terminales.signage-materials.store           (alta; multipart: photo0..4, photo10, photo20)
      POST admin.terminales.signage-materials.update  {cd}    (edición)
    Campos enviados (los mismos que lee screen_saver_register.php / pic_up.php):
      categorize_value_0_new, categorize_value_0, title, comment, filetype, photo{0..4,10,20},
      pic_extension[x], pic_flg[x], play_frame_sec, pic_max (5), pic_cate_folder, hb_which (solo alta), cd, act.
--}}
@extends('layouts.legacy-popup')

@php
    $isNew = ! (isset($material) && $material->exists);
    $mode = $isNew ? '新規登録' : '修正';
    $hasOld = session()->hasOldInput();
    $materialCd = $isNew ? '' : $material->cd;
    $filetype = old('filetype', $isNew ? '' : $material->filetype);
    // pic_flg: el legacy usa lo enviado si vuelve con error y lo guardado en la BD si no
    $picFlags = $hasOld ? (array) old('pic_flg', []) : ($isNew ? [] : ($material->picFlags ?? []));
    // pic_extension: siempre el de la BD (en alta no hay)
    $picExtensions = $isNew ? [] : ($material->picExtensions ?? []);
    $picTexts = $isNew ? [] : ($material->picTexts ?? []);
    $picMax = 5;
    $picFolder = 'hp/uploads/c7/screen_saver/' . $materialCd;
@endphp

@section('title', '放映ファイル管理 ' . $mode . ' - ' . ($siteName ?? ''))

@section('js')
<script type="text/javascript" src="{{ asset('legacy/system/category7/digital_signage/js/user.js') }}"></script>

<script type="text/javascript" src="{{ asset('legacy/system/js/jquery-1.3.2.min.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/js/jquery-ui-1.7.2.custom.min.js') }}"></script>
<script type="text/javascript">
$(document).ready(function() {

	$("#filetype").change(function(){

	check_p = $("#filetype").val();


		if(check_p == "画像ファイル"){

			$("#pic_forms").css("display","block");
			$("#flv_forms").css("display","none");
			$("#swf_forms").css("display","none");
		}


		if(check_p == "SWFファイル"){

			$("#pic_forms").css("display","none");
			$("#flv_forms").css("display","none");
			$("#swf_forms").css("display","block");
		}

		if(check_p == "FLVファイル"){

			$("#pic_forms").css("display","none");
			$("#flv_forms").css("display","block");
			$("#swf_forms").css("display","none");
		}
	});

});
</script>
@endsection

@section('content')
@php
    // Mensaje de error como el legacy («※» + texto del Form Request)
    $err = fn (string $field) => $errors->has($field) ? '※' . $errors->first($field) : null;
@endphp
<div class="cnt-page">
<x-ui.page-header :title="'放映ファイル管理 ' . $mode" />

<form method="post" name="form1" id="form1" class="form" action="{{ $isNew ? route('admin.terminales.signage-materials.store') : route('admin.terminales.signage-materials.update', $materialCd) }}" enctype="multipart/form-data">
@csrf
<x-ui.card title="放映ファイル管理">

<x-ui.field label="カテゴリ" for="categorize_value_0" :error="$err('categorize_value_0')">
	<div class="cnt-inline">
	<input type="text" name="categorize_value_0_new" id="categorize_value_0_new" maxlength="10" class="ui-input" value="{{ old('categorize_value_0_new') }}" aria-label="カテゴリ (新規)" />
	<select name="categorize_value_0" id="categorize_value_0" class="ui-select"@if ($errors->has('categorize_value_0')) aria-invalid="true"@endif>
<option value="">選択して下さい</option>
@foreach ($categories as $category)
<option value="{{ $category }}"{{ old('categorize_value_0', $isNew ? '' : $material->categorize_value_0) == $category ? ' selected' : '' }}>{{ $category }}</option>
@endforeach
	</select>
	</div>
</x-ui.field>

<x-ui.field label="タイトル" for="title" required :error="$err('title')">
	<input type="text" name="title" id="title" maxlength="100" class="ui-input" value="{{ old('title', $isNew ? '' : $material->title) }}"@if ($errors->has('title')) aria-invalid="true"@endif />
</x-ui.field>

<x-ui.field label="コメント" for="comment" required :error="$err('comment')">
	<input type="text" name="comment" id="comment" maxlength="100" class="ui-input" value="{{ old('comment', $isNew ? '' : $material->comment) }}"@if ($errors->has('comment')) aria-invalid="true"@endif />
</x-ui.field>

<x-ui.field label="ファイルタイプ" for="filetype" required :error="$err('filetype')">
	<select name="filetype" id="filetype" class="ui-select"@if ($errors->has('filetype')) aria-invalid="true"@endif>
		<option{{ $filetype == '画像ファイル' ? ' selected' : '' }}>画像ファイル</option>
		<option{{ $filetype == 'SWFファイル' ? ' selected' : '' }}>SWFファイル</option>
		<option{{ $filetype == 'FLVファイル' ? ' selected' : '' }}>FLVファイル</option>
	</select>
</x-ui.field>

<x-ui.field label="ファイル" :error="$err('files')">
{{-- ////////////////////////// 画像 --}}
<div style="display:{{ ($filetype == '画像ファイル' || $filetype == '') ? 'block' : 'none' }}" id="pic_forms">
<div class="cnt-files">
@for ($x = 0; $x < $picMax; $x++)
	<div class="cnt-file">
		<span class="cnt-file__num">{{ $x + 1 }}</span>
		@if (($picFlags[$x] ?? null) == '1')<img src="{{ asset($picFolder . '/' . $x . 's' . ($picExtensions[$x] ?? '')) }}?t={{ time() }}" alt="{{ $picTexts[$x] ?? '' }}" title="{{ $picTexts[$x] ?? '' }}" class="cnt-file__img" />@endif
		<div class="cnt-file__body">
			<input type="file" name="photo{{ $x }}" class="ui-input" aria-label="画像 {{ $x + 1 }}" />
			<span class="cnt-muted">1280 x 1024</span>
			<input type="hidden" name="pic_extension[{{ $x }}]" value="{{ $picExtensions[$x] ?? '' }}" />
			<div class="cnt-options">
				<x-ui.radio :name="'pic_flg[' . $x . ']'" value="1" label="表示する" :checked="($picFlags[$x] ?? null) == '1'" />
				<x-ui.radio :name="'pic_flg[' . $x . ']'" value="0" label="しない" :checked="($picFlags[$x] ?? null) != '1'" />
			</div>
		</div>
	</div>
@endfor
</div>
<input type="hidden" name="pic_max" value="{{ $picMax }}">
<input type="hidden" name="pic_cate_folder" value="../../../hp/uploads/c7/screen_saver">
</div>{{-- ////////////////////////// 画像 END --}}

<div style="display:{{ $filetype == 'FLVファイル' ? 'block' : 'none' }}" id="flv_forms">
{{-- ////////////////////////// FLV (el legacy reservaba aquí el reproductor: «プレイヤー設置予定地») --}}
	<div class="cnt-file__body">
		<input type="file" name="photo10" class="ui-input" aria-label="flvファイル" />
		<span class="cnt-muted">flvファイル</span>
		<input type="hidden" name="pic_extension[10]" value="{{ $picExtensions[0] ?? '' }}" />
		<div class="cnt-options">
			<x-ui.radio name="pic_flg[10]" value="1" label="表示する" :checked="($picFlags[0] ?? null) == '1'" />
			<x-ui.radio name="pic_flg[10]" value="0" label="しない" :checked="($picFlags[0] ?? null) != '1'" />
		</div>
	</div>
</div>{{-- ////////////////////////// FLV END --}}

<div style="display:{{ $filetype == 'SWFファイル' ? 'block' : 'none' }}" id="swf_forms">
{{-- ////////////////////////// SWF: el legacy incrustaba <object>/<embed> de "<cd>/20<ext>"; Flash no se reproduce --}}
@if (($picFlags[0] ?? null) == '1')
@include('admin.terminales.partials.swf-placeholder', ['fileName' => '20' . ($picExtensions[0] ?? '')])
@endif
	<div class="cnt-file__body">
		<input type="file" name="photo20" class="ui-input" aria-label="swfファイル" />
		<span class="cnt-muted">swfファイル</span>
		<input type="hidden" name="pic_extension[20]" value="{{ $picExtensions[0] ?? '' }}" />
		<div class="cnt-options">
			<x-ui.radio name="pic_flg[20]" value="1" label="表示する" :checked="($picFlags[0] ?? null) == '1'" />
			<x-ui.radio name="pic_flg[20]" value="0" label="しない" :checked="($picFlags[0] ?? null) != '1'" />
		</div>
		<div class="cnt-inline">
			<label for="play_frame_sec" class="ui-field__label">再生時間</label>
			<input type="text" name="play_frame_sec" id="play_frame_sec" maxlength="3" class="ui-input cnt-w-num" value="{{ old('play_frame_sec', $isNew ? '' : $material->play_frame_sec) }}" inputmode="numeric" />秒
		</div>
	</div>
</div>{{-- ////////////////////////// SWF END --}}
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
<input type="hidden" name="cd" id="cd" value="{{ $materialCd }}" />
{{-- No está en el legacy: sin él los materiales nuevos nunca salían en el listado filtrado por display --}}
<input type="hidden" name="tb_display_cd" id="tb_display_cd" value="{{ old('tb_display_cd', $isNew ? request('tb_display_cd') : $material->tb_display_cd) }}" />
<input type="hidden" name="act" id="act" value="up" />
<x-ui.button variant="primary" type="submit" name="send" id="send" value="この内容で登録する">この内容で登録する</x-ui.button>
</x-slot:footer>
</x-ui.card>
</form>
</div>
@endsection
