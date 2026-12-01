{{-- Legacy: system/category5/kintai/config.php (各種設定データ). UI moderna (x-ui.*, 2026-12-01), mismos campos, ids y JS: 登録店舗 (cambia la página), horas
     de corte/始業/終業 (minutos de 5 en 5), CSV mensual de un empleado y 背景画像. La sección シフト区分管理 del
     legacy es su propia pantalla (menú スケジュール管理): aquí queda un enlace. Sin el botón Flash del cliente AIR
     ni la sesión de ajax_session_update.php (solo la usaba ese botón).
     Variables: $shopCd, $shops, $times (['kijun'|'start'|'end' => [h, m]]), $staff, $yy, $mm, $thumb ([w, h]|null), $error --}}
@extends('layouts.legacy')

@section('menu', 'operaciones')

@section('title', '各種設定データ - '.($siteName ?? '').' - ')

@section('body_class', 'config')

@section('js')
<script type="text/javascript" src="/system/js/jquery.alerts.js"></script>{{-- jAlert de CSV出力 (el layout moderno también lo carga) --}}
<script type="text/javascript">
<!--

// =============================================================================
// 登録店舗セレクト変更
// =============================================================================

$(document).ready(function(){

	$('#shop').change(function(){

		location.href = "{{ route('admin.operaciones.kintai.config.edit') }}?shop="+$(this).val();

	});

});

// =============================================================================
// 月別勤怠のCSV出力
// =============================================================================

function csvOutput(){

	var staffCd = $('#monthly_csv_user').val();	// スタッフ選択
	var yy = $('#monthly_csv_yy').val();		// 年選択
	var mm = $('#monthly_csv_mm').val();		// 月選択

	if(staffCd != ""){
		location.href = "{{ route('admin.operaciones.kintai.csv.monthly') }}?staff="+staffCd+"&yy="+yy+"&mm="+mm+"";
	}else{
		jAlert("スタッフを選択してください。", "入力エラー");
	} // if(staffCd != "") --- END

} // function csvOutput() --- END

// =============================================================================
// フォーム送信確認
// =============================================================================

function submitCheck(){

	var ret = confirm("更新処理を行います。\nよろしいですか？");

	return ret;

} // function submitCheck() --- END

-->
</script>
@endsection

@section('content')
<x-ui.page-header title="各種設定データ" description="勤怠の各種設定データの変更ができます。" />
@if ($error !== '')
<x-ui.alert variant="danger" class="mb-5"><p class="errorText">{!! $error !!}</p></x-ui.alert>
@endif

<div class="configArea">
<form action="{{ route('admin.operaciones.kintai.config.update') }}" class="form" method="post" name="form1" onsubmit="return submitCheck();" enctype="multipart/form-data">
@csrf

<x-ui.card class="mb-5">
<div class="ui-grid">
<x-ui.field label="登録店舗" for="shop">
<select name="shop" id="shop" class="ui-select">
@include('admin.operaciones.partials.options', ['placeholder' => '▼店舗選択', 'options' => $shops, 'selected' => $shopCd])
</select>
</x-ui.field>

@foreach (['kijun' => '日付変更基準時間', 'start' => '始業時間', 'end' => '終業時間'] as $key => $label)
<x-ui.field :label="$label" :for="$key.'_time_h'">
<span class="inline-flex flex-wrap items-center gap-2">
<select name="{{ $key }}_time_h" id="{{ $key }}_time_h" class="ui-select w-auto">
@for ($i = 0; $i < 24; $i++)
<option value="{{ sprintf('%02d', $i) }}"@if ($times[$key][0] === $i) selected="selected"@endif>{{ sprintf('%02d', $i) }}</option>
@endfor
</select>時
<select name="{{ $key }}_time_m" class="ui-select w-auto" aria-label="{{ $label }}（分）">
@for ($i = 0; $i < 60; $i += 5)
<option value="{{ sprintf('%02d', $i) }}"@if ($times[$key][1] === $i) selected="selected"@endif>{{ sprintf('%02d', $i) }}</option>
@endfor
</select>分
</span>
</x-ui.field>
@endforeach
</div>

<x-ui.field label="月別勤怠のCSV出力" for="monthly_csv_user">
<span class="flex flex-wrap items-center gap-2">
<select id="monthly_csv_user" name="monthly_csv_user" class="ui-select w-auto min-w-48">
<option value="">選択してください</option>
@foreach ($staff as $member)
<option value="{{ $member->cd }}">{!! e($member->name, false) !!}</option>
@endforeach
</select>
<select name="monthly_csv_yy" id="monthly_csv_yy" class="ui-select w-auto" aria-label="年">
@for ($i = 1990; $i <= (int) now(\App\Services\Operaciones\LegacyMonth::TIMEZONE)->format('Y'); $i++)
<option value="{{ $i }}"@if ($yy === $i) selected="selected"@endif>{{ $i }}</option>
@endfor
</select>年
<select name="monthly_csv_mm" id="monthly_csv_mm" class="ui-select w-auto" aria-label="月">
@for ($i = 1; $i <= 12; $i++)
<option value="{{ sprintf('%02d', $i) }}"@if ($mm === $i) selected="selected"@endif>{{ sprintf('%02d', $i) }}</option>
@endfor
</select>月
<x-ui.button name="csv" id="csv" onclick="csvOutput();" value="CSV出力" icon="download">CSV出力</x-ui.button>
</span>
</x-ui.field>

<x-ui.field label="勤怠打刻画面の背景画像" for="upfile" class="mb-0">
@if ($thumb)
<div><img src="/hp/uploads/c5/kintai/{{ $shopCd }}/thum.jpg?t={{ time() }}" width="{{ $thumb[0] }}" height="{{ $thumb[1] }}" alt="現在表示中の背景画像" class="rounded-ctl border border-line" /></div>
@endif
<input name="upfile" id="upfile" type="file" size="50" class="max-w-full text-sm" />
</x-ui.field>

<x-slot:footer>
<input type="submit" name="act" id="act" class="ui-btn ui-btn--primary" value="　　登録　　" />
</x-slot:footer>
</x-ui.card>

</form>
<!--/.configArea--></div>

<x-ui.card title="シフト区分管理">
<x-ui.button :href="route('admin.operaciones.shift-kinds.index')" icon="arrow-right">シフト区分管理</x-ui.button>
</x-ui.card>
@endsection
