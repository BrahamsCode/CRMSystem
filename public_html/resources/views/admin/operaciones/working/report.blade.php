{{-- Legacy: system/category5/working/working_chouhyou.php (帳票管理; <title> 日別シフト管理 como el legacy).
     Mismo HTML con el bootstrap y el datepicker del módulo schedule. Cambios: el jQuery es el 3.7.1 del layout
     (`$1113` apunta a él, sin jquery-1.3.2); el master puede elegir cualquier tienda (el legacy siempre volvía a la
     primera); solo se ven los empleados de la tienda elegida.
     Variables: $ym ('Y/m'), $shops, $shop, $staff, $staffCd, $days [día => day, w, color, attendance, return_office],
       $totals (minutos)
     UI moderna (2026-12-01): sin Bootstrap 3 ni sus modales (no se usaban); queda bootstrap-datepicker en #datetimepicker1
     (mismo ym yyyy/mm). Filtros en tarjeta, días en dos tablas x-ui y totales en x-ui.stat. --}}
@extends('layouts.legacy')

@section('menu', 'operaciones')

@section('title', '日別シフト管理 - '.($siteName ?? ''))

@php($returnDay = \App\Services\Operaciones\Working\WorkingReport::RETURN_DAY)
@php($hm = fn ($m) => \App\Services\Operaciones\Working\WorkingReport::hourMin($m))

@section('css')
<link rel="stylesheet" href="/system/category5/schedule/css/datepicker.css" />
@endsection

@section('js')
<script type="text/javascript" src="/system/category5/schedule/js/bootstrap-datepicker.js"></script>
<script type="text/javascript" src="/system/category5/schedule/js/bootstrap-datepicker.ja.min.js"></script>
<script>
var $1113 = jQuery;
</script>
<script type="text/javascript">
$1113(function () {
	$1113('#datetimepicker1').datepicker({
		format: 'yyyy/mm',
		language: 'ja',
		autoclose: true,
		minViewMode: 'months'
	});
});

$(document).ready(function() {
	$(".ac2").accordion('option', 'active', 0);
});
</script>
@endsection

@section('content')
<x-ui.page-header title="帳票管理" />

<form action="{{ route('admin.operaciones.working.report') }}">
<x-ui.card class="mb-5">
<div class="flex flex-wrap items-end gap-x-6 gap-y-4">
<x-ui.field label="日付" for="datetimepicker1" class="mb-0">
<input class="form-control date ui-input w-40" id="datetimepicker1" name="ym" value="{{ $ym }}" autocomplete="off" />
</x-ui.field>
<x-ui.field label="店舗名" :for="auth('admin')->user()?->can('nucleo.master') ? 'shop_cd' : null" class="mb-0">
@can('nucleo.master')
				<select id="shop_cd" class="form-control ui-select w-auto min-w-48" name="shop_cd">
					<option value="">未選択</option>
@foreach ($shops as $s)
<option value="{{ $s->cd }}" @selected($s->cd === $shop?->cd) >{!! e($s->kaishamei, false) !!}</option>
@endforeach
				</select>
@else
				<p class="m-0 py-2 font-bold">{!! e($shop?->kaishamei, false) !!}</p>
				<input type="hidden" name="shop_cd" id="shop_cd" value="{{ $shop?->cd }}" />
@endcan
</x-ui.field>
<x-ui.field label="スタッフ名" for="staff_cd" class="mb-0">
			<select id="staff_cd" class="form-control ui-select w-auto min-w-48" name="staff_cd">
				<option value="">未選択</option>
@foreach ($staff as $member)
						<option value="{{ $member->cd }}" @selected($member->cd === $staffCd)>{!! e($member->name, false) !!}</option>
@endforeach
			</select>
</x-ui.field>
<input type="submit" class="ui-btn ui-btn--primary" value="確認する">
</div>
</x-ui.card>
</form>

<div class="mb-5 grid gap-5 lg:grid-cols-2">
@foreach ([0, 1] as $col)
<div class="ui-table-wrap">
<table class="ui-table op-center">
<thead>
				<tr>
					<th scope="col" class="text-center">日</th>
					<th scope="col" class="text-center">曜日</th>
					<th scope="col" class="text-center">出社</th>
					<th scope="col" class="text-center">退社</th>
				</tr>
</thead>
<tbody>
@foreach (range(1, $returnDay) as $v)
@php($sDate = $days[$v + $returnDay * $col] ?? null)
@if ($sDate === null)
						<tr>
							<td colspan="4">&nbsp;</td>
						</tr>
@else
						<tr>
							<td>{{ $sDate['day'] }}</td>
							<td style="color:{{ $sDate['color'] }}">{{ $sDate['w'] }}</td>
							<td>{{ $sDate['attendance'] }}</td>
							<td>{{ $sDate['return_office'] }}</td>
						</tr>
@endif
@endforeach
</tbody>
</table>
</div>
@endforeach
</div>

<x-ui.stats>
<x-ui.stat label="就業時間合計" :value="$hm($totals['working'])" icon="clock" />
<x-ui.stat label="時間外合計" :value="$hm($totals['overtime'])" icon="clock" />
<x-ui.stat label="休出勤合計" :value="$hm($totals['holiday'])" icon="calendar" />
<x-ui.stat label="出勤日数" :value="number_format($totals['attendances'])" icon="calendar" />
<x-ui.stat label="欠勤時間" :value="$hm($totals['absenteeism'])" icon="clock" />
<x-ui.stat label="有給利用日数" :value="number_format($totals['paidUseDays'])" icon="calendar" />
</x-ui.stats>
@endsection
