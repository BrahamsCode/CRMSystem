{{--
    Legacy: system/category9/yoyaku/yoyaku_kinou_config.php (予約設定 > 機能設定; ventana emergente sin menú).
    Variables:
      $timeIntervals  int[]   intervalos permitidos (5, 10, 15, 20, 30, 40, 60).
      $timeInterval   int     admin_master.yoyaku_time_interval (30 si vacío o fuera de la lista).
      $meyasuJikanFlg string  admin_master.meyasu_jikan_flg ('9' = 表示しない).
      $isTablet       bool    terminal tablet: 閉じる con roid.windowClose().
      $saved          bool    se acaba de guardar (legacy act=reg): aviso .tsuchiArea y recarga del padre.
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

	$("#mess").empty().html('<div class="tsuchiArea">設定しました。</div>');
	$(".tsuchiArea").animate({ opacity: "toggle" }, 1500 , "easeInQuart",function(){
		parent.location.reload(true);
	});

@elseif (! $errors->any())
	$("#mess").hide();
@endif
});
</script>

<script type="text/javascript" src="{{ asset('legacy/system/js/ajaxupload-3.5.js') }}"></script>
@endsection

@section('content')
<x-ui.card title="予約設定" class="mb-0">
@include('admin.reservas.settings._nav', ['current' => 'features'])

<div id="mess" class="rs-mess">@if ($errors->any()){{ $errors->first() }}@endif</div>


<h3 class="mb-3 text-[15px] font-bold">機能設定</h3>
<form action="{{ route('admin.reservas.settings.features.update') }}" method="post" name="form1" class="form">
@csrf

<table class="tableBox rs-table is-stack">

	<tr>

		<th><label for="time_interval">予約時間間隔</label></th>

		<td>
			<select name="time_interval" id="time_interval" class="ui-select w-auto">
@foreach ($timeIntervals as $interval)
			<option value="{{ $interval }}" @selected($interval == $timeInterval)>{{ $interval }}</option>
@endforeach
			</select>&nbsp;分
		</td>

	</tr>

	<tr>
		<th><label for="time_interval">目安時間の表示</label></th>

		<td>
			<input type="radio" id="meyasu_jikan_flg1" name="meyasu_jikan_flg" value="" @checked($meyasuJikanFlg != '9') />&nbsp;<label for="meyasu_jikan_flg1">表示する</label>&emsp;
			<input type="radio" id="meyasu_jikan_flg2" name="meyasu_jikan_flg" value="9" @checked($meyasuJikanFlg == '9') />&nbsp;<label for="meyasu_jikan_flg2">表示しない</label>
		</td>

	</tr>

</table>

<div class="rs-actions hideSection">
<input type="hidden" name="act" id="act" value="reg" />
<x-ui.button variant="primary" type="submit" name="enter" id="enter" value="確定" icon="check">確定</x-ui.button>
<button type="button" class="ui-btn" value="閉じる" onclick="{{ $isTablet ? 'roid.windowClose();' : "window.parent.popUpWinClose('');" }}">閉じる</button>
</div>

</form>



</x-ui.card>
@endsection
