{{-- Legacy: system/category5/schedule/staff_shift_month.php (月別シフト管理). UI moderna (2026-12-01) como el diario: misma cuadrícula y
     add.shift.js (data-day por fila), modales x-ui.modal, arrastre táctil. Cambios: solo los días que tiene el mes; $1113 = jQuery del layout; @json.
     Variables: $day (día 1), $month, $d, $shops, $shopCd, $staff, $staffCd, $member, $slots, $hours, $shifts, $kinds, $months --}}
@extends('layouts.legacy')

@section('menu', 'operaciones')

@section('title', '月別シフト管理 - '.($siteName ?? ''))

@php
    $lastSlot = array_key_last($slots);
    $timeStr = array_map(fn ($s) => $s['h'].':'.$s['m'], $slots);
    $jsData = (object) array_map(fn ($s) => ['cd' => (string) $s['staff_cd'], 'start' => $s['start'], 'end' => $s['end'],
        'kubun' => rawurlencode((string) $s['kubun']), 'komment' => rawurlencode((string) $s['komment'])], $shifts);
    $ym = $day->format('Y').'年'.$day->format('m').'月';
@endphp

@section('css')
<link rel="stylesheet" href="/system/category5/schedule/css/bootstrap.min.css" />
<link rel="stylesheet" href="/system/category5/schedule/css/time_table.css" />
<link rel="stylesheet" href="/system/category5/schedule/css/add.style.css" />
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
<script type="text/javascript">
$(document).ready(function() {
	$(".ac3").accordion('option', 'active', 0);
});
</script>
@endsection

@section('content')
<div class="op-shift">
<x-ui.page-header title="月別シフト管理" />

<form action="{{ route('admin.operaciones.shifts.month') }}" method="get" name="form1">
	<input name="d" type="hidden" class="d" value="{{ $d }}" />
<x-ui.card class="mb-5">
	<div class="op-shift__control">
		<div id="calendarControl" class="clearfix">
		<div id="dateDispArea">
		<div id="nenDisp"><span>{{ $day->format('Y') }}</span>年 <span>{{ $day->format('m') }}</span>月</div>
		<div class="shop_select left">
@can('nucleo.master')
				<label for="shop_select_month">店舗選択 :</label> <select name="shop_cd" id="shop_select_month" class="shopSelect ui-select">
@foreach ($shops as $cd => $name)
				<option value="{{ $cd }}" @selected($cd === $shopCd) >{!! e($name, false) !!}</option>
@endforeach
				</select>
@else
				{!! e($shops->first(), false) !!}
				<input type="hidden" name="shop_cd" id="shop_cd" value="{{ $shopCd }}" />
@endcan
		</div>
		<div class="shop_select">
			<label for="staff_select_month">スタッフ選択 :</label> <select name="staff_cd" id="staff_select_month" class="ui-select">
				<option value="">選択してください</option>
@foreach ($staff as $row)
				<option value="{{ $row->cd }}" @selected($row->cd === $staffCd)>{!! $row->name !!}</option>
@endforeach
			</select>
		</div>
		</div>
		<!-- /#calendarControl --></div>
		<div class="flex flex-wrap gap-2">
@foreach ($months as $option)
@php($label = $option->format('Y').'年'.$option->format('m').'月')
					<button class="ui-btn ui-btn--sm {{ $label === $ym ? 'ui-btn--primary' : '' }} setTimeYM" data-value="{{ $option->format('Ym01') }}" >{{ $label }}</button>
@endforeach
		</div>
	</div>
<x-slot:footer>
	<div class="center flex justify-center">
		<button type="button" onclick="document.form1.submit()" class="ui-btn ui-btn--primary">選択条件のシフトを表示</button>
	</div>
</x-slot:footer>
</x-ui.card>
</form>

<form method="post" name="sche_body" id="sche_body" class="form" action="{{ route('admin.operaciones.shifts.month.save') }}">
@csrf
<input type="hidden" name="year" value="{{ $day->format('Y') }}">
<input type="hidden" name="month" value="{{ $day->format('m') }}">
<input type="hidden" name="day" value="{{ $day->format('d') }}">
<input type="hidden" name="shop_cd" id="shop_cd" value="{{ $shopCd }}" />
<input type="hidden" name="staff_cd" id="staff_cd" value="{{ $staffCd ?: '' }}" />
<input name="d" type="hidden" class="d" value="{{ $d }}" />
@foreach ($shifts as $key => $shift)
<input type="hidden" name="sch[{{ $key }}]" class="sch{{ $key }}" value="{{ $shift['staff_cd'] }}_{{ $shift['start_unix'] }}_{{ $shift['end_unix'] }}">
@endforeach
<x-ui.card :title="trim(html_entity_decode((string) $member?->name, ENT_QUOTES | ENT_HTML5, 'UTF-8') . ' ' . $ym . ' シフト一覧')" flush class="op-shift__board">
			<div id="printArea" class="center-block">
@if ($staff->isEmpty())
				<div class="noData">
					対象のスタッフ情報がありません。
				</div>
@else
				<table class="table table-bordered table-striped timeTableBase">
@if ($member)
@foreach (range(1, $month->daysInMonth()) as $dayNo)
@php($key = $dayNo - 1)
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
										<a href="#modal{{ $key }}" role="button" class="ui-btn ui-btn--sm op-shift__staff" data-toggle="modal">
											{{ $day->format('Y') }} / {{ $day->format('m') }} / {{ $dayNo }}
										</a>
									</th>
								</tr>
							</table>
						</th>
						<td class="timeTableWrapper staffCD" id="timeTable{{ $key }}" data-staff_cd="{{ $key }}" data-day="{{ $dayNo }}">
							<div class="timeTable">
							</div>
						</td>
					</tr>
@endforeach
@endif
				</table>
@if ($member)
				{{-- Modales fuera de la tabla: la columna de nombres es position:absolute con z-index (time_table.css) y los dejaría detrás --}}
@foreach (range(1, $month->daysInMonth()) as $dayNo)
@php($key = $dayNo - 1)
										<x-ui.modal :name="'modal'.$key" title="スケジュール設定">
										<div id="modal{{ $key }}" class="modal op-shift-modal" tabindex="-1" role="dialog">
											<div class="modal-body">
												<x-ui.field label="スタッフ名"><p class="m-0">{!! $member->name !!}</p></x-ui.field>
												<x-ui.field label="シフト開始時間" :for="'modal'.$key.'-sk'">
												<select name="sk" id="modal{{ $key }}-sk" class="sk_select ui-select w-auto">
@foreach ($timeStr as $time)
														<option value="{{ $time }}">{{ $time }}</option>
@endforeach
												</select>
												</x-ui.field>
												<x-ui.field label="シフト終了時間" :for="'modal'.$key.'-ek'">
												<select name="ek" id="modal{{ $key }}-ek" class="ek_select ui-select w-auto">
@foreach ($timeStr as $time)
														<option value="{{ $time }}">{{ $time }}</option>
@endforeach
												</select>
												</x-ui.field>
@if ($kinds->isNotEmpty())
												<x-ui.field label="役職" :for="'modal'.$key.'-kubun'">
												<select name="kubun" id="modal{{ $key }}-kubun" class="kubun_select ui-select">
@foreach ($kinds as $kind)
														<option value="{{ $kind->cd }}">{{ $kind->name }}</option>
@endforeach
												</select>
												</x-ui.field>
@endif
												<x-ui.field label="メモ" :for="'modal'.$key.'-komment'">
												<div class="form-group">
													<textarea name="komment" id="modal{{ $key }}-komment" class="form-control komment_textarea ui-textarea"></textarea>
												</div>
												</x-ui.field>
											</div>
											<div class="modal-footer">
												<button type="button" class="ui-btn" data-dismiss="modal">閉じる</button>
												<button type="button" class="ui-btn ui-btn--primary setShift" data-dismiss="modal" data-staff_cd="{{ $key }}">設定</button>
											</div>
										</div>
										</x-ui.modal>
@endforeach
@endif
@endif
			</div>
@if ($staff->isNotEmpty())
<x-slot:footer>
			<div class="submitWrap">
				<input type="hidden" name="mode" value="update">
				<button type="button" onclick="document.sche_body.submit()" class="ui-btn ui-btn--primary">更新</button>
			</div>
</x-slot:footer>
@endif
</x-ui.card>
			<p id="results" class="center-block" style="display:none;"></p>
</form>
@include('admin.operaciones.shifts.partials.shift-modal', ['id' => 'modalEdit', 'staffName' => null, 'button' => 'setShiftEdit', 'staffCd' => null])
</div>
@endsection
