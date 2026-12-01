{{--
    ディスプレイ 詳細 (legacy: display_detail.php).

    Contrato de datos:
      $display   SignageDisplay  fila de tb_display (filtrada por tienda): cd, name, comment, tb_c7_movie_program_cds
      $program   SignageProgram|null  tb_c7_movie_program de tb_c7_movie_program_cds (disp_flg <> '9', por tienda);
                 se usan name y vertical_setting (tamaño del popup de プレビュー)
      $shopCd    int|null  tienda de la sesión (query shop_cd del reproductor)
      $siteName  string    (compartida por el núcleo) nombre del sitio para el <title>

    Request leído directamente (como el legacy): register_type (título), kensu, page, shop_cd.

    Rutas:
      GET|POST admin.terminales.signage-displays.index         (<<一覧へ戻る, POST como el legacy)
      GET|POST admin.terminales.signage-displays.edit    {cd}  (編集する, POST como el legacy)
      POST     admin.terminales.signage-displays.destroy {cd}  (削除する, tras confirm())
      Vista previa: /digitalsignage/index2.php?shop_cd=&display_cd= (URL pública del reproductor, se conserva).

    Diferencias con el legacy: tras PHP 7/8 el legacy no imprime el nombre del programa y siempre abre la
    vista previa a 900x550; aquí se muestra $program->name y se usa su vertical_setting. El enlace プレビュー
    sale, como en el legacy, cuando tb_c7_movie_program_cds no está vacío.
    UI moderna (paso 1, S4): ficha en x-ui.card; la プレビュー (antes $pop de popupwindow-1.8 en iframe) es
    partials/preview-modal con la misma URL del reproductor; los tres formularios (一覧へ戻る, 編集する, 削除する)
    envían lo mismo.
--}}
@extends('layouts.legacy')

@php
    $isPortrait = ($program?->vertical_setting) == 'portrait';
    $previewWidth = $isPortrait ? '550' : '900';
    $previewHeight = $isPortrait ? '900' : '550';
@endphp

@section('menu', 'terminales')

@section('title', 'ディスプレイ管理' . (request('register_type') == 'new' ? ' 新規登録' : ' 修正') . ' - ' . ($siteName ?? ''))

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac1").accordion('option', 'active', 0);
});
</script>
<script type="text/javascript"><!--

function delChk () {
    var flg = confirm ( "削除するとこの端末に登録されている広告も一緒に削除されます。\n削除してもよろしいですか？\n\n削除しない場合は[キャンセル]ボタンを押して下さい");

    return flg;
}



--></script>

<script type="text/javascript" src="{{ asset('legacy/system/js/ajaxupload-3.5.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/js/jquery.maskedinput-1.2.2.js') }}"></script>


@endsection

@section('content')
@php
    $previewUrl = url('digitalsignage/index2.php') . '?shop_cd=' . ($shopCd ?? '') . '&display_cd=' . $display->cd;
@endphp
<div class="cnt-page">
<x-ui.page-header title="ディスプレイ管理">
<x-slot:actions>
@include('admin.terminales.partials.sub-navi', ['family' => 'displays'])
</x-slot:actions>
</x-ui.page-header>

<x-ui.card title="ディスプレイ管理">
<dl class="cnt-dl">
	<div><dt>端末名</dt><dd>{{ $display->name }}</dd></div>
	<div><dt>メモ</dt><dd>{{ $display->comment }}</dd></div>
	<div><dt>ディスプレイ出力</dt><dd>
		<div class="cnt-inline">
		<span>{{ $program?->name }}</span>
@if ($display->tb_c7_movie_program_cds != '')
		<x-ui.button size="sm" icon="monitor" class="cnt-preview" data-preview-src="{{ $previewUrl }}">プレビュー</x-ui.button>
@endif
		</div>
	</dd></div>
</dl>

<x-slot:footer>
<form method="post" name="form1" id="form1" class="form cnt-footer-start" action="{{ route('admin.terminales.signage-displays.index') }}">
@csrf
<input type="hidden" name="kensu" id="kensu" value="{{ request('kensu') }}" />
<input type="hidden" name="page" id="page" value="{{ request('page') }}" />
<x-ui.button variant="ghost" type="submit" name="enter" id="enter" icon="chevron-left" value="&lt;&lt;一覧へ戻る">一覧へ戻る</x-ui.button>
</form>
<form method="post" name="form3" id="form2" class="form" action="{{ route('admin.terminales.signage-displays.destroy', $display->cd) }}" onsubmit="return delChk()">
@csrf
<input type="hidden" name="delete_flg" id="delete_flg" value="del">
<input type="hidden" name="cd" id="cd" value="{{ $display->cd }}" />
<input type="hidden" name="kensu" id="kensu" value="{{ request('kensu') }}" />
<input type="hidden" name="page" id="page" value="{{ request('page') }}" />
<input type="hidden" name="shop_cd" id="shop_cd" value="{{ request('shop_cd') }}" />
<x-ui.button variant="danger" type="submit" name="delete" id="delete" icon="trash" value="削除する">削除する</x-ui.button>
</form>
<form method="post" name="form1" id="form1" class="form" action="{{ route('admin.terminales.signage-displays.edit', $display->cd) }}">
@csrf
<input type="hidden" name="cd" id="cd" value="{{ $display->cd }}" />
<x-ui.button variant="primary" type="submit" name="enter" id="enter" icon="pencil" value="編集する">編集する</x-ui.button>
</form>
</x-slot:footer>
</x-ui.card>

@if ($display->tb_c7_movie_program_cds != '')
@include('admin.terminales.partials.preview-modal', ['width' => $previewWidth, 'height' => $previewHeight])
@endif
</div>
@endsection
