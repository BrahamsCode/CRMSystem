{{--
    Legacy: system/category9/yoyaku/yoyaku_form_config.php (予約設定 > 予約フォーム設定; ventana emergente sin menú).
    Variables:
      $basicFields Collection  filas tb_koumoku (system_cate '9', tb_name 'tb_yoyaku', tb_koumoku name/name_kana/mail/tel), orden cd.
      $freeFields  Collection  filas tb_koumoku free_koumoku_* de tb_yoyaku, orden rank.
      $isTablet    bool        terminal tablet: 閉じる con roid.windowClose().
      $saved       bool        se acaba de guardar (legacy act=reg): mensaje y recarga de window.opener.
    UI moderna (paso 1, S3 en préstamo de S2): x-ui.card con la navegación de 予約設定 (settings/_nav) y estilos comunes
    (settings/_estilos, tabla apilada en móvil); mismos form1, #mess, .hideSection, ids y JS.
--}}
@extends('layouts.legacy-popup')

@section('title', '予約設定 - ' . ($siteName ?? config('app.name')))

@section('css')
@include('admin.reservas.settings._estilos')
<style>.rs-grid { min-width: 420px; } .rs-grid tr > :first-child { width: 40%; }</style>
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {

@if ($saved)
	$("#mess").html('設定しました。').show();
	setTimeout('hideMess()', 2000);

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
@include('admin.reservas.settings._nav', ['current' => 'form'])

<div id="mess" class="rs-mess"></div>


<h3 class="mb-3 text-[15px] font-bold">予約フォーム設定</h3>
<form action="{{ route('admin.reservas.settings.form.update') }}" method="post" name="form1" class="form">
@csrf

<p class="h3Title mt-4 mb-2 font-semibold">基本項目設定</p>
@if ($basicFields->isNotEmpty())
<div class="ui-table-wrap"><table class="tableBox rs-table rs-grid">
	<tr>
		<th>項目名</th>
		<th class="is-center">入力</th>
		<th class="is-center">必須</th>
		<th class="is-center">CSV</th>
	</tr>
@foreach ($basicFields as $koumoku)
	<tr>
		<th>{{ $koumoku->tb_koumoku_name }}</th>

		<td class="is-center">
		<input type="checkbox" name="koumoku_disp_{{ $koumoku->tb_koumoku }}" value="1" @checked($koumoku->koumoku_disp == 1) @disabled($koumoku->tb_koumoku_name == '名前') />
		</td>

		<td class="is-center">
		<input type="checkbox" name="koumoku_check_{{ $koumoku->tb_koumoku }}" value="1" @checked($koumoku->koumoku_check == 1) @disabled($koumoku->tb_koumoku_name == '名前') />
		</td>

		<td class="is-center">
		<input type="checkbox" name="koumoku_select_{{ $koumoku->tb_koumoku }}" value="1" @checked($koumoku->koumoku_select == 1) @disabled($koumoku->tb_koumoku_name == '名前') />
		</td>
	</tr>
@endforeach



</table></div>
@endif


@if ($freeFields->isNotEmpty())
<p class="h3Title mt-4 mb-2 font-semibold">フリー項目設定</p>
<div class="ui-table-wrap"><table class="tableBox rs-table rs-grid">
	<tr>
		<th>項目名</th>
		<th class="is-center">入力</th>
		<th class="is-center">必須</th>
		<th class="is-center">CSV</th>
	</tr>
@foreach ($freeFields as $koumoku)
	<tr>
		<th>
		<input type="text" name="free_koumoku_name_{{ $koumoku->cd }}" value="{{ $koumoku->tb_koumoku_name }}" class="inputS ui-input" />
		<input type="hidden" name="free_koumoku_cd[]" value="{{ $koumoku->cd }}" />
		</th>

		<td class="is-center">
		<input type="checkbox" name="free_koumoku_disp_{{ $koumoku->cd }}" value="1" @checked($koumoku->koumoku_disp == 1) />
		</td>

		<td class="is-center">
		<input type="checkbox" name="free_koumoku_check_{{ $koumoku->cd }}" value="1" @checked($koumoku->koumoku_check == 1) />
		</td>

		<td class="is-center">
		<input type="checkbox" name="free_koumoku_select_{{ $koumoku->cd }}" value="1" @checked($koumoku->koumoku_select == 1) />
		</td>
	</tr>
@endforeach

</table></div>
@endif

<div class="rs-actions hideSection">
<input type="hidden" name="act" id="act" value="reg" />
<x-ui.button variant="primary" type="submit" name="enter" id="enter" value="確定" icon="check">確定</x-ui.button>
<button type="button" class="ui-btn" value="閉じる" onclick="{{ $isTablet ? 'roid.windowClose();' : "window.parent.popUpWinClose('');" }}">閉じる</button>
</div>

</form>



</x-ui.card>
@endsection
