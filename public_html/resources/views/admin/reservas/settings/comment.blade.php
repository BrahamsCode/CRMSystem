{{--
    Legacy: system/category9/yoyaku/yoyaku_comment_config.php (予約設定 > 注釈設定; ventana emergente sin menú).
    Variables:
      $commentFields array<int,string>  cd de tb_manage_words => etiqueta (content_name 'mobile_yoyaku[<etiqueta>]').
      $comments      array<int,string>  cd => naiyou actual ('' si no hay fila).
      $isTablet      bool               terminal tablet: 閉じる con roid.windowClose().
      $saved         bool               se acaba de guardar (legacy act=reg): recarga de window.opener.
    El legacy no mostraba mensaje tras guardar ($msg nunca se asignaba): se mantiene igual.
    UI moderna (paso 1, S3 en préstamo de S2): x-ui.card con la navegación de 予約設定 (settings/_nav) y estilos comunes
    (settings/_estilos, tabla apilada en móvil); mismos form1, #mess, .hideSection, ids y JS.
--}}
@extends('layouts.legacy-popup')

@section('title', '予約設定 - ' . ($siteName ?? config('app.name')))

@section('css')
@include('admin.reservas.settings._estilos')
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {

@if ($saved)
	window.opener.location.reload();
@endif
});




function hideMess() {
		$("#mess").hide().html('');
}
</script>

<script type="text/javascript" src="{{ asset('legacy/system/js/ajaxupload-3.5.js') }}"></script>
@endsection

@section('content')
<x-ui.card title="予約設定" class="mb-0">
@include('admin.reservas.settings._nav', ['current' => 'comment'])

<div id="mess" class="rs-mess"></div>


<h3 class="mb-3 text-[15px] font-bold">注釈設定</h3>
<form action="{{ route('admin.reservas.settings.comment.update') }}" method="post" name="form1" class="form">
@csrf

<p class="h3Title mt-4 mb-2 font-semibold">予約フォーム</p>
<table class="tableBox rs-table is-stack">
<tr>
<th>項目名</th>
<th class="is-center">内容</th>
</tr>
@foreach ($commentFields as $cd => $label)
<tr>
<th>{{ $label }}</th>
<td>
<textarea name="comment_{{ $cd }}" id="comment_{{ $cd }}" class="inputL ui-textarea" cols="50" rows="3">{{ $comments[$cd] ?? '' }}</textarea>
</td>
</tr>
@endforeach
</table>



<div class="rs-actions hideSection">
<input type="hidden" name="act" id="act" value="reg" />
<x-ui.button variant="primary" type="submit" name="enter" id="enter" value="確定" icon="check">確定</x-ui.button>
<button type="button" class="ui-btn" value="閉じる" onclick="{{ $isTablet ? 'roid.windowClose();' : "window.parent.popUpWinClose('');" }}">閉じる</button>
</div>

</form>



</x-ui.card>
@endsection
