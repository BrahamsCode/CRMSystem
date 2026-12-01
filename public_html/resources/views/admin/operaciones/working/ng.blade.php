{{-- Legacy: system/category5/working/ng_work_list.php (勤怠一覧, variante: corrige solo 出勤状況/出勤区分 en una ventanita).
     UI moderna (x-ui.*, 2026-12-01): mismos ids y creatForm(); la ventanita .henkouForm con los tokens; 編集 y 戻る son botones.
     Cambios: el AJAX es $.post (el legacy usaba $.getJSON, un GET que escribía) y no envía horas, así que no borra las
     marcas (el legacy las vaciaba); la paginación funciona (el legacy leía $page sin definir: siempre la 1);
     戻る es un GET al calendario con el dd de la lista.
     Variables: $rows (WorkTimeService::dayRows), $shop, $day, $dd, $shopCd, $kensu, $page, $total, $from, $pager --}}
@extends('layouts.legacy')

@section('menu', 'operaciones')

@section('title', '勤怠一覧 - '.($siteName ?? ''))

@php
    $hm = fn ($t) => $t?->format('H:i');
    $kensuUrl = route('admin.operaciones.working.ng', ['shop_cd' => $shopCd, 'dd' => $dd]);
    $changeUrl = route('legacy.operaciones.working-change');
    $hhmm = function (?float $sum) {
        $hours = (int) $sum;
        $mins = (int) (($sum - $hours) * 60);

        return ($hours < 10 ? '0'.$hours : $hours).':'.($mins < 10 ? '0'.$mins : $mins);
    };
@endphp

@section('css')
<style>
/* Ventanita de corrección que pinta creatForm() dentro de #btnArea<i>. UI moderna: tokens en lugar de #336699 y en el
   flujo de la celda (el legacy la ponía en absolute; dentro del scroll de la tabla quedaba recortada) */
.henkouArea {
	text-align: left;
}
.henkouForm {
	display: inline-block;
	min-width: 220px;
	margin: 8px 0 0;
	padding: 12px 14px;
	border: 1px solid var(--crm-line-strong);
	border-radius: var(--crm-radius-card);
	background: var(--crm-surface);
	box-shadow: var(--crm-shadow-lg);
	white-space: normal;
}
.henkouForm legend {
	float: left;
	width: 100%;
	margin: 0 0 8px;
	padding: 0;
	font-size: 13px;
	font-weight: 700;
	color: var(--crm-ink);
}
.henkouForm form { clear: both; }
.henkouForm p { margin: 0 0 6px; }
.henkouForm select { margin: 2px 0 8px; }
</style>
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac2").accordion('option', 'active', 0);
});
</script>

<script type="text/javascript">

var jikkouFlg = 0;
var dousaFlg;

function creatForm(val){

		$(".henkouArea").remove();
		jikkouFlg = 0;

		if(jikkouFlg == 0){

			henkouForm = "<div class=\"henkouArea\">";
			henkouForm += "<fieldset class=\"henkouForm\"\><legend>訂正内容を入力</legend>";
			henkouForm += "<form method=\"post\" name=\"henkouForm" + val + "\" id=\"henkouForm" + val + "\" class=\"form\" >";
			henkouForm += "<p>" + $("#staffID" + val).attr("number") + "</p>";
			henkouForm += "<p>「" + $("#staffName" + val).text() + "」修正</p>";
			henkouForm += "出勤状況<select name=\"user_syukkin_flg\" id=\"user_syukkin_flg\" class=\"selectBox ui-select\">";
			henkouForm += "<option value=\"\"></option>";
			henkouForm += "<option value=\"早出\">早出</option>";
			henkouForm += "<option value=\"出勤\">出勤</option>";
			henkouForm += "<option value=\"遅刻\">遅刻</option>";
			henkouForm += "</select><br />";
			henkouForm += "出勤区分<select name=\"user_syukkin_kubun\" id=\"user_syukkin_kubun\" class=\"selectBox ui-select\">";
			henkouForm += "<option value=\"\"></option>";
			henkouForm += "<option value=\"早退\">早退</option>";
			henkouForm += "<option value=\"残業\">残業</option>";
			henkouForm += "<option value=\"退社\">退社</option>";
			henkouForm += "</select><br />";
			henkouForm += "<input type=\"submit\" name=\"kettei\" id=\"kettei\" class=\"btn ui-btn ui-btn--sm ui-btn--primary\" value=\"決定\" />&nbsp;";
			henkouForm += "<input type=\"button\" name=\"close\" id=\"close\" class=\"btn ui-btn ui-btn--sm\" value=\"閉じる\" />";
			henkouForm += "</form>";
			henkouForm += "</fieldset>";
			henkouForm += "</div>";

			$("#btnArea" + val).append(henkouForm);

			jikkouFlg = 1;
			dousaFlg = val;

			$("#close").click(function () {
				$(".henkouArea").remove();
				jikkouFlg = 0;
			});

			$("#kettei").click(function () {
				staff_cd = $("#staffID" + val).attr("number");
				nengappi = $("#dd").val();
				syukkin_flg = $("#user_syukkin_flg").val();
				syukkin_kubun = $("#user_syukkin_kubun").val();
				$.post(@json($changeUrl),{
					staff_cd: staff_cd,
					nengappi: nengappi,
					syukkin_flg: syukkin_flg,
					syukkin_kubun: syukkin_kubun
				}, function (data) {
					$("#syukkin_flg"+val).html(data.shukkin_flg);
					$("#syukkin_kubun"+val).html(data.shukkin_kubun);
				}, "json");
				$(".henkouArea").remove();
				jikkouFlg = 0;
				return false;
			});

		}

}
</script>
@endsection

@section('content')
<x-ui.page-header title="勤怠一覧">
@if ($total > 0)
<p class="ui-page-header__desc"><span class="attention">{{ $day->year }}年{{ $day->month }}月{{ $day->day }}日<BR>{{ $from + 1 }}件～{{ $from + $kensu }}件目/{{ $total }}件中</span></p>
@endif
</x-ui.page-header>

<div class="form">
@if ($total > 0)
<div class="ui-toolbar">
<x-ui.field label="表示件数" for="kensu_act" class="maxListLength grow-0 basis-auto">
<select name="kensu_act" id="kensu_act" class="selectBox ui-select w-auto" onchange="location.href={{ json_encode($kensuUrl) }}+'&kensu='+this.value"><option value="{{ $kensu }}" selected>{{ $kensu }}</option>
<option value="" ></option>
@for ($n = 1; $n <= $maxPage; $n++)
<option value="{{ $n * 10 }}" {{ $kensu === $n * 10 ? 'selected' : '' }}>{{ $n * 10 }}</option>
@endfor
</select>
</x-ui.field>
</div>

<div class="ui-table-wrap">
<table class="ui-table">
<thead>
  <tr>
    <th scope="col">スタッフID</th>
    <th scope="col">名前</th>
    <th scope="col">出勤時間</th>
    <th scope="col">退勤時間</th>
    <th scope="col">労働時間</th>
    <th scope="col">休憩回数</th>
    <th scope="col">出勤状況</th>
    <th scope="col">出勤区分</th>
    <th scope="col"><span class="sr-only">編集</span></th>
  </tr>
</thead>
<tbody>
@foreach ($rows as $i => $row)
	<tr>
    <td id="staffID{{ $i }}" number="{{ $row['staff']->cd }}">{{ $row['staff']->id }}</td>
    <td id="staffName{{ $i }}" class="font-bold whitespace-nowrap"><span title="{!! e($row['staff']->name_kana, false) !!}">{!! e($row['staff']->name, false) !!}</span></td>
@if ($row['record'])
    <td class="whitespace-nowrap">{{ $row['in'] ? $hm($row['in']).'('.$hm($row['start']).')' : '' }}</td>
    <td class="whitespace-nowrap">{{ $row['out'] ? $hm($row['out']) : '' }}</td>
    <td>{{ $row['sum'] ? $hhmm($row['sum']) : '' }}</td>
    <td id="gaisyutu_cnt{{ $i }}" class="whitespace-nowrap">@if ($row['in']){{ $row['breaks'] }}({{ $shop?->break_time }}分)@endif</td>
    <td id="syukkin_flg{{ $i }}">{{ $row['flg'] }}</td>
    <td id="syukkin_kubun{{ $i }}">{{ $row['kubun'] }}</td>
    <td id="btnArea{{ $i }}" class="whitespace-nowrap text-right">@if ($row['in'])<button type="button" class="ui-btn ui-btn--sm" onclick="creatForm({{ $i }})"><x-ui.icon name="pencil" :size="15" />編集</button>@endif</td>
@else
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td class="text-right"><button type="button" class="ui-btn ui-btn--sm" disabled><x-ui.icon name="pencil" :size="15" />編集</button></td>
@endif
  </tr>
@endforeach
</tbody>
</table>
</div>
@else
<x-ui.card>
<x-ui.empty icon="search" title="検索条件に合ったスタッフは、見つかりませんでした。再度検索してください" />
</x-ui.card>
@endif

<div class="mt-5 flex flex-wrap items-center justify-between gap-4">
<form method="get" name="send_work_list" id="send_work_list" class="form" action="{{ route('admin.operaciones.working.calendar') }}">
<x-ui.button type="submit" name="send_work_list_btn" id="send_work_list_btn" value="戻る" icon="chevron-left">戻る</x-ui.button>
<input type="hidden" name="dd" id="dd" value="{{ $dd }}" />
<input type="hidden" name="se_flg" id="se_flg" value="1" />
<input type="hidden" name="act" id="act" value="up" />
</form>
@include('admin.operaciones.working.partials.pager', [
    'routeName' => 'admin.operaciones.working.ng',
    'params' => ['kensu' => $kensu, 'se_flg' => 1, 'shop_cd' => $shopCd, 'dd' => $dd, 'act' => 'up'],
])
</div>

</div>
@endsection
