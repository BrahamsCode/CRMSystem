{{-- Legacy: system/category5/kintai/kintai_update.php (勤怠データ編集). UI moderna (x-ui.*, 2026-12-01): mismos campos, ids y JS (勤務状況 ≠ 出勤 desactiva
     los selectores; 外出/戻り se marcan en pareja para borrar) y mensajes. Cambios: 一括削除 por POST con CSRF;
     al volver a pintar con errores se muestran las horas enviadas (el legacy mostraba las guardadas en 出勤/退勤);
     備考 escapado.
     Variables: $hiduke, $staffCd, $shopCd, $yy/$mm/$dd, $hours, $hasData, $staffName, $current, $kinmuStatus, $bikou,
     $statuses, $shukkin/$taikin (['cd', 'value' => [hora, minuto]]), $gaishutu/$modori (lista de lo mismo),
     $showNewOuting, $newValues, $errorText, $query --}}
@extends('layouts.legacy')

@section('menu', 'operaciones')

@section('title', '勤怠データ編集 - '.($siteName ?? '').' - ')

@section('body_class', 'kintaiUpdate')

@section('js')
<script type="text/javascript" src="/system/js/jquery.alerts.js"></script>
<script type="text/javascript">
$(document).ready(function() {
	$(".ac2").accordion('option', 'active', 0);
});

// =============================================================================
// 戻るボタン
// =============================================================================

function pageBack(){

	location.href = "{!! route('admin.operaciones.kintai.index', $query) !!}";

} // function pageBack() --- END

// =============================================================================
// 削除ボタン
// =============================================================================

function dataDelete(){


	jConfirm("チェックの入っているデータを全て削除します。\nよろしいですか？", "削除確認", function(ret){

		if(ret == false){
			return false;
		}else{


			var cds = [];

			// 外出・戻り
			$('input[name="gaishutu_del[]"],input[name="modori_del[]"]').each(function(){

				if($(this).attr("checked")) cds.push($(this).val());

			});

			// 退勤
			var taikinObj = $('input[name="taikin_del"]');

			if(taikinObj.attr("checked") && taikinObj.val() != "") cds.push(taikinObj.val());


			// 削除チェックがあれば実行
			if(cds.length > 0){

				var form = document.getElementById('deleteForm');

				for (var i = 0; i < cds.length; i++) {
					var input = document.createElement('input');
					input.type = 'hidden'; input.name = 'cd[]'; input.value = cds[i];
					form.appendChild(input);
				}

				form.submit();

			} // if(cds.length > 0) --- END


		} // if(ret == false) --- END

	});


} // function dataDelete() --- END

// =============================================================================
// フォームの送信時にdisabledを解除
// =============================================================================

function undisabled(){

	$('#scheduleTbl select').attr('disabled',false);
	return true;

} // function undisabled() --- END

// =============================================================================

$(document).ready(function(){


	// 削除チェックボックス --------------------------------------------------------

	$('input[name="gaishutu_del[]"],input[name="modori_del[]"]').bind("click",function(){

		var thisId = $(this).attr("id").split("_");
		var checkedVal = $(this).attr("checked");

		// 「外出」と「戻り」をセットで削除するためにチェックを連動させる

		if(thisId[0] == "modori"){

			$("#gaishutu_del_"+thisId[2]).attr("checked",checkedVal)

		}else{

			$("#modori_del_"+thisId[2]).attr("checked",checkedVal)

		}

	});


	// 勤務状況セレクト ------------------------------------------------------------

	function statusChange() {

		var currentStatus = $('#status').val();	// 選択内容

		if(currentStatus != "出勤"){

			$('#userStatus1').hide();
			$('#userStatus2').show();

			$('#scheduleTbl select').attr('disabled',true);

		}else{

			$('#userStatus1').show();
			$('#userStatus2').hide();

			$('#scheduleTbl select').attr('disabled',false);

		} // if(currentStatus != "出勤") --- END

	}

	// イベントリスナー

	$('#status').change(statusChange);

	// 初期表示

	statusChange();

	// -----------------------------------------------------------------------------


});
</script>
@endsection

@section('content')
<x-ui.page-header title="勤怠データ編集" />

<form id="form1" class="form" method="post" action="{{ route('admin.operaciones.kintai.update', $hiduke) }}">
@csrf
@method('PUT')

@if ($hasData)
@if ($errorText !== '')
<x-ui.alert variant="danger" class="mb-5"><p class="errorText">{!! $errorText !!}</p></x-ui.alert>
@endif

<x-ui.card :title="$yy . '/' . sprintf('%02d', $mm) . '/' . sprintf('%02d', $dd) . ' 勤怠データ'" class="configArea inputArea mb-5">
<div class="ui-grid">
<x-ui.field label="名前">
<p class="m-0 py-2 font-bold">{{ $staffName }}</p>
</x-ui.field>

<x-ui.field label="ステータス">
<p class="m-0 py-2">
<span id="userStatus1">{{ $current }}</span>
<span id="userStatus2">---</span>
</p>
</x-ui.field>

<x-ui.field label="勤務状況" for="status">
<select id="status" name="status" class="ui-select">
@foreach ($statuses as $status)
<option value="{{ $status }}"@if ($kinmuStatus === $status) selected="selected"@endif>{{ $status }}</option>
@endforeach
</select>
</x-ui.field>
</div>

<x-ui.field label="備考" for="bikou">
<textarea class="ui-textarea inputM2" cols="40" rows="4" id="bikou" name="bikou">{{ $bikou }}</textarea>
</x-ui.field>
</x-ui.card>

<x-ui.card>
<div id="scheduleTbl" class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">

<div class="ui-field mb-0">
<p class="ui-field__label">出勤</p>
<span class="inline-flex items-center gap-2">
<select id="shukkin_h" name="shukkin_h" class="ui-select w-auto" aria-label="時">
@include('admin.operaciones.kintai.partials.time-options', ['type' => 'hour', 'selected' => $shukkin['value'][0]])
</select>
:
<select id="shukkin_m" name="shukkin_m" class="ui-select w-auto" aria-label="分">
@include('admin.operaciones.kintai.partials.time-options', ['type' => 'minute', 'selected' => $shukkin['value'][1]])
</select>
<input type="hidden" name="shukkin_cd" value="{{ $shukkin['cd'] }}" />
</span>
</div>

<div class="ui-field mb-0">
<p class="ui-field__label">外出</p>
@foreach ($gaishutu as $key => $row)
<span class="inline-flex items-center gap-2">
<select id="gaishutu_h_{{ $key }}" name="gaishutu_h[]" class="ui-select w-auto" aria-label="時">
@include('admin.operaciones.kintai.partials.time-options', ['type' => 'hour', 'selected' => $row['value'][0], 'blank' => false])
</select>
:
<select id="gaishutu_m_{{ $key }}" name="gaishutu_m[]" class="ui-select w-auto" aria-label="分">
@include('admin.operaciones.kintai.partials.time-options', ['type' => 'minute', 'selected' => $row['value'][1], 'blank' => false])
</select>
<input type="hidden" name="gaishutu_cd[]" value="{{ $row['cd'] }}" />
<input type="checkbox" name="gaishutu_del[]" id="gaishutu_del_{{ $key }}" value="{{ $row['cd'] }}" aria-label="削除" />
</span>
@endforeach
@if ($showNewOuting)
<span class="inline-flex items-center gap-2">
<select id="gaishutu_h_new" name="gaishutu_h_new" class="ui-select w-auto" aria-label="時">
@include('admin.operaciones.kintai.partials.time-options', ['type' => 'hour', 'selected' => $newValues['gaishutu'][0]])
</select>
:
<select id="gaishutu_m_new" name="gaishutu_m_new" class="ui-select w-auto" aria-label="分">
@include('admin.operaciones.kintai.partials.time-options', ['type' => 'minute', 'selected' => $newValues['gaishutu'][1]])
</select>
</span>
@endif
</div>

<div class="ui-field mb-0">
<p class="ui-field__label">戻り</p>
@foreach ($modori as $key => $row)
<span class="inline-flex items-center gap-2">
<select id="modori_h_{{ $key }}" name="modori_h[]" class="ui-select w-auto" aria-label="時">
@include('admin.operaciones.kintai.partials.time-options', ['type' => 'hour', 'selected' => $row['value'][0], 'blank' => false])
</select>
:
<select id="modori_m_{{ $key }}" name="modori_m[]" class="ui-select w-auto" aria-label="分">
@include('admin.operaciones.kintai.partials.time-options', ['type' => 'minute', 'selected' => $row['value'][1], 'blank' => false])
</select>
<input type="hidden" name="modori_cd[]" value="{{ $row['cd'] }}" />
<input type="checkbox" name="modori_del[]" id="modori_del_{{ $key }}" value="{{ $row['cd'] }}" aria-label="削除" />
</span>
@endforeach
<span class="inline-flex items-center gap-2">
<select id="modori_h_new" name="modori_h_new" class="ui-select w-auto" aria-label="時">
@include('admin.operaciones.kintai.partials.time-options', ['type' => 'hour', 'selected' => $newValues['modori'][0]])
</select>
:
<select id="modori_m_new" name="modori_m_new" class="ui-select w-auto" aria-label="分">
@include('admin.operaciones.kintai.partials.time-options', ['type' => 'minute', 'selected' => $newValues['modori'][1]])
</select>
</span>
</div>

<div class="ui-field mb-0">
<p class="ui-field__label">退勤</p>
<span class="inline-flex items-center gap-2">
<select id="taikin_h" name="taikin_h" class="ui-select w-auto" aria-label="時">
@include('admin.operaciones.kintai.partials.time-options', ['type' => 'hour', 'selected' => $taikin['value'][0]])
</select>
:
<select id="taikin_m" name="taikin_m" class="ui-select w-auto" aria-label="分">
@include('admin.operaciones.kintai.partials.time-options', ['type' => 'minute', 'selected' => $taikin['value'][1]])
</select>
<input type="hidden" name="taikin_cd" value="{{ $taikin['cd'] }}" />
<input type="checkbox" name="taikin_del" value="{{ $taikin['cd'] }}" aria-label="削除" />
</span>
</div>

<!--■■ /#scheduleTbl ■■--></div>

<x-slot:footer>
<div class="btnBox flex flex-wrap justify-end gap-2">
<input type="button" name="del" class="ui-btn ui-btn--danger" onclick="dataDelete();" value=" チェックをいれたデータを一括削除 " />
<input type="button" name="back" class="ui-btn" onclick="pageBack();" value="　　戻る　　" />
<input type="submit" name="enter" id="enter" class="ui-btn ui-btn--primary" onclick="undisabled();" value="　　更新　　" />
<!--□□ /.btnBox □□--></div>
</x-slot:footer>
</x-ui.card>

<input type="hidden" name="act" value="up" />
<input type="hidden" name="staff" value="{{ $staffCd }}" />
<input type="hidden" name="yy" value="{{ $yy }}" />
<input type="hidden" name="mm" value="{{ sprintf('%02d', $mm) }}" />
<input type="hidden" name="dd" value="{{ sprintf('%02d', $dd) }}" />
<input type="hidden" name="shop" value="{{ $shopCd }}" />
@else
<x-ui.card>
<x-ui.empty icon="inbox" title="勤怠データがありません。">
<input type="button" name="back" class="ui-btn" onclick="pageBack();" value="　戻る　" />
</x-ui.empty>
</x-ui.card>
@endif

</form>

<form id="deleteForm" method="post" action="{{ route('admin.operaciones.kintai.records.destroy', $hiduke) }}" class="hidden">
@csrf
@method('DELETE')
<input type="hidden" name="staff" value="{{ $staffCd }}" />
<input type="hidden" name="yy" value="{{ $yy }}" />
<input type="hidden" name="mm" value="{{ sprintf('%02d', $mm) }}" />
<input type="hidden" name="dd" value="{{ sprintf('%02d', $dd) }}" />
<input type="hidden" name="shop" value="{{ $shopCd }}" />
</form>
@endsection
