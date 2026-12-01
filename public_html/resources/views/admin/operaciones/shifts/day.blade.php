{{-- Legacy: system/category5/schedule/staff_shift.php (日別シフト管理). UI moderna (2026-12-01): tarjetas y componentes alrededor de la
     misma cuadrícula (bootstrap.min.css, time_table.css y add.style.css siguen: add.shift.js mide en px; colores y
     alrededores en resources/css/ui/operaciones.css); modales con
     x-ui.modal en lugar del plugin de Bootstrap; arrastre táctil en add.shift.js (ShiftTouch); html2canvas para 印刷. Cambios: el jQuery del módulo ya es el 3.7.1 del layout,
     así que `$1113` apunta al mismo; los datos del JS se emiten con @json; la fecha enlaza al propio día (el legacy
     enlazaba a time_table.php?shop=1&d=20150825, que no existe; el <a> se mantiene por el color de #dateDisp a:link).
     Variables: $day (CarbonImmutable), $d (Ymd), $shops, $shopCd, $staff, $slots, $hours, $shifts, $kinds, $calendars, $print --}}
@extends('layouts.legacy')

@section('menu', 'operaciones')

@section('title', '日別シフト管理 - '.($siteName ?? ''))

@php
    $w = ['日', '月', '火', '水', '木', '金', '土'];
    $lastSlot = array_key_last($slots);
    $timeStr = array_map(fn ($s) => $s['h'].':'.$s['m'], $slots);
    $jsData = (object) array_map(fn ($s) => ['cd' => (string) $s['staff_cd'], 'start' => $s['start'], 'end' => $s['end'],
        'kubun' => rawurlencode((string) $s['kubun']), 'komment' => rawurlencode((string) $s['komment'])], $shifts);
@endphp

@section('css')
<link rel="stylesheet" href="/system/category5/schedule/css/bootstrap.min.css" />
<link rel="stylesheet" href="/system/category5/schedule/css/time_table.css" />
<link rel="stylesheet" href="/system/category5/schedule/css/add.style.css" />
@if ($print)
<style>
body {
	-webkit-print-color-adjust: exact;
}
.timeTable{
	background-color: #E2E6E8 !important;
}
.timeTableBase > tbody > tr > th:first-child,
.timeTableBase > tbody > tr > th:nth-child(2),
.dataTh th {
	background-color: #F9F9F9 !important;
	border:none;
}
.setTh table,
.setTh table td,
.setTh table th{
	border:none;
}
#header,
.h2Title,
.leftNavi,
.submitWrap,
#calendarControlWrap,
.crm-nav,
.crm-top,
.crm-foot,
.crm-skip,
.ui-page-header
{
	display:none !important;
}
.crm-main{
	padding: 0 !important;
}
.main2{
	margin-left: 0px;
}
#printArea{
	display:block;
	height: auto !important;
}
.reserve{
	background-color: #B3DA8E !important;
}
</style>
@endif
@endsection

@section('js')
<script>
function inverseObject (obj, keyIsNumber) {
  return Object.keys(obj).reduceRight(function (ret, k) {
    return (ret[obj[k]] = keyIsNumber ? parseInt(k, 10) : k, ret);
  }, {});
}
var $1113 = jQuery;
var data = @json($jsData);
var INTERVAL = 34;
var test;
@if ($slots)
var unixData = @json(array_map(fn ($s) => (string) $s['u'], $slots));
var houeData = @json(array_column($slots, 'h'));
var minuData = @json(array_column($slots, 'm'));
var staffKindAry = @json((object) $kinds->pluck('name', 'cd')->map(fn ($name) => e($name))->all()); {{-- add.shift.js lo pinta con .html() --}}
var staffKindColorAry = @json((object) $kinds->pluck('color', 'cd')->all());
var timeStrData = inverseObject( @json($timeStr) );
@endif
var shopWorkTime = [ "{{ sprintf('%02d', $hours['start'][0]) }}", "{{ sprintf('%02d', $hours['start'][1]) }}" ];
</script>
<script type="text/javascript" src="/system/category5/schedule/js/add.shift.js?v={{ filemtime(public_path('legacy/system/category5/schedule/js/add.shift.js')) }}"></script>{{-- versión: sin ella el navegador usaba la copia vieja en caché --}}
<script src="/system/category5/schedule/js/html2canvas.js"></script>
<script>
// UI moderna (S5, 2026-12-01): los modales son x-ui.modal (Alpine) en lugar del plugin de Bootstrap 3. add.shift.js y la
// plantilla siguen usando data-toggle="modal" (href="#modal…") y data-dismiss="modal": aquí se traducen a open/close-modal.
$(document).on('click', '[data-toggle="modal"]', function (e) {
	e.preventDefault();
	window.dispatchEvent(new CustomEvent('open-modal', { detail: String($(this).attr('href') || '').replace(/^#/, '') }));
});
$(document).on('click', '[data-dismiss="modal"]', function () {
	window.dispatchEvent(new CustomEvent('close-modal', { detail: $(this).closest('.modal').attr('id') }));
});
</script>
<script>
function screenshot( selector) {
	var element = $(selector)[0];
	html2canvas(element, { onrendered: function(canvas) {
		var imgData = canvas.toDataURL();
		$('#screen_image')[0].src = imgData;
		$("#printArea").hide();
		window.print();
	}});
}
$(document).ready(function() {
	$(".ac3").accordion('option', 'active', 0);
});
@if ($print)
$(document).ready(function() {
	screenshot("#printArea");
});
function printShift(){
	screenshot("#printArea");
	return false;
}
@else
function printShift(){
	{{-- @json y no {{ }}: el escape HTML dejaba «&amp;d=» en la URL y la ventana imprimía el día de hoy, no el elegido --}}
	window.open(@json(route('admin.operaciones.shifts.day', ['shop_cd' => $shopCd, 'd' => $d]).'&print'), 'printWindow', 'width={{ 100 + 140 + 34 * count($slots) }}, height=300, menubar=no, toolbar=no, scrollbars=yes');
	return false;
}
@endif
</script>
@endsection

@section('content')
<div class="op-shift">
<x-ui.page-header title="日別シフト管理" />

<div id="calendarControlWrap" class="mb-5">
<x-ui.card>
<div id="calendarControl" class="op-shift__control">
<div id="dateDispArea">
<div id="nenDisp"><span>{{ $day->year }}</span>年</div>
<div id="dateDisp"><a href="{{ route('admin.operaciones.shifts.day', ['d' => $d, 'shop_cd' => $shopCd]) }}">{{ $day->format('m') }}/{{ $day->format('d') }}<span>({{ $w[$day->dayOfWeek] }})</span></a></div>
<div class="shop_select">
<form action="{{ route('admin.operaciones.shifts.day') }}" method="get" name="form1" class="flex flex-wrap items-center gap-2">
	<input type="hidden" name="d" value="{{ $d }}">
@can('nucleo.master')
		<label for="shop_select_day">店舗選択 :</label> <select name="shop_cd" id="shop_select_day" class="ui-select">
@foreach ($shops as $cd => $name)
		<option value="{{ $cd }}" @selected($cd === $shopCd) >{!! e($name, false) !!}</option>
@endforeach
		</select>
@else
		{!! e($shops->first(), false) !!}
		<input type="hidden" name="shop_cd" id="shop_cd" value="{{ $shopCd }}" />
@endcan
	<button type="button" onclick="document.form1.submit()" class="ui-btn ui-btn--primary">店舗選択</button>
</form>
</div>
</div>
<div class="op-shift__cals">
@foreach ($calendars as $month)
@include('admin.operaciones.shifts.partials.small-calendar', ['month' => $month, 'selected' => $day, 'shopCd' => $shopCd])
@endforeach
</div>
<!-- /#calendarControl --></div>
</x-ui.card>
</div>

<form method="post" name="sche_body" id="sche_body" class="form" action="{{ route('admin.operaciones.shifts.save') }}">
@csrf
<input type="hidden" name="year" value="{{ $day->year }}">
<input type="hidden" name="month" value="{{ $day->format('m') }}">
<input type="hidden" name="day" value="{{ $day->format('d') }}">
<input type="hidden" name="d" value="{{ $d }}">
<input type="hidden" name="shop_cd" id="shop_cd" value="{{ $shopCd }}" />
@foreach ($shifts as $key => $shift)
<input type="hidden" name="sch[{{ $key }}]" class="sch{{ $key }}" value="{{ $shift['staff_cd'] }}_{{ $shift['start_unix'] }}_{{ $shift['end_unix'] }}">
@endforeach
<x-ui.card :title="$day->year . '年' . $day->format('m') . '月' . $day->format('d') . '日 シフト一覧'" flush class="op-shift__board">
@unless ($print)
<x-slot:actions>
<x-ui.button icon="printer" size="sm" onclick="printShift(); return false;">印刷</x-ui.button>
</x-slot:actions>
@endunless
			<div id="printArea" class="center-block">
			<div id="printAreaInner">
@if ($staff->isEmpty())
				<div class="noData">
					対象のスタッフ情報がありません。
				</div>
@else
				<table class="table table-bordered table-striped timeTableBase">
@foreach ($staff as $member)
					<tr style="height: 24px;">
						<th class="op-shift__gap">&nbsp;</th>
						<th class="setTh staffData">
							<table>
								<tr class="dataTh">
@foreach ($slots as $k => $slot)
@if ($k !== $lastSlot)
											<th class="op-shift__slot"><div>{{ $slot['h'] }}:{{ $slot['m'] }}</div></th>
@endif
@endforeach
								</tr>
							</table>
						</th>
					</tr>
					<tr>
						<th class="op-shift__name">
							<table>
								<tr>
									<th colspan="2">
										{{-- tb_staff.name se guarda con get_form2 (ya escapado) --}}
										<a href="#modal{{ $member->cd }}" role="button" class="ui-btn ui-btn--sm op-shift__staff" data-toggle="modal">{!! $member->name !!}</a>
									</th>
								</tr>
							</table>
						</th>
						<td class="timeTableWrapper staffCD" id="timeTable{{ $member->cd }}" data-staff_cd="{{ $member->cd }}">
							<div class="timeTable">
							</div>
						</td>
					</tr>
@endforeach
				</table>
				{{-- Modales fuera de la tabla: la columna de nombres es position:absolute con z-index (time_table.css) y los dejaría detrás --}}
@foreach ($staff as $member)
				@include('admin.operaciones.shifts.partials.shift-modal', ['id' => 'modal'.$member->cd, 'staffName' => $member->name, 'button' => 'setShift', 'staffCd' => $member->cd])
@endforeach
				@include('admin.operaciones.shifts.partials.shift-modal', ['id' => 'modalEdit', 'staffName' => null, 'button' => 'setShiftEdit', 'staffCd' => null])
@endif
			</div>
			</div>
<x-slot:footer>
			<div class="submitWrap">
				<input type="hidden" name="mode" value="update">
				<button type="button" onclick="document.sche_body.submit()" class="ui-btn ui-btn--primary">更新</button>
			</div>
</x-slot:footer>
</x-ui.card>
			<p id="results" class="center-block" style="display:none;"></p>
</form>
<div id="output_screen">
  <img id="screen_image" src="" alt="">
</div>
</div>
@endsection
