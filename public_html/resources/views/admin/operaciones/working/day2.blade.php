{{-- Legacy: system/category5/working/work_list2.php (勤怠一覧, variante: corrige por AJAX con change_syukkin.php).
     UI moderna (x-ui.*, 2026-12-01): mismos ids, #dummy y creatForm(); 編集 y 戻る son botones (antes GIF).
     Cambios: la recarga espera a que termine el AJAX (el legacy navegaba sin esperar); 戻る es un GET al calendario;
     la salida sin redondeo calculado se pinta "()" (el legacy pintaba la hora de epoch 0).
     Variables: $rows (WorkTimeService::dayRows), $shop, $day, $dd, $shopCd, $kensu, $page, $total, $from, $pager --}}
@extends('layouts.legacy')

@section('menu', 'operaciones')

@section('title', '勤怠一覧 - '.($siteName ?? ''))

@php
    $hm = fn ($t) => $t?->format('H:i');
    $selfUrl = route('admin.operaciones.working.day2', ['page' => $page, 'shop_cd' => $shopCd, 'dd' => $dd, 'kensu' => $kensu]);
    $kensuUrl = route('admin.operaciones.working.day2', ['shop_cd' => $shopCd, 'dd' => $dd]);
    $onDecide = '			$("#dummy").load('.json_encode(route('legacy.operaciones.working-change')).',{
				staff_cd: staff_cd,
				nengappi: nengappi,
				syukkin_hour: syukkin_hour,
				syukkin_min: syukkin_min,
				taikin_hour: taikin_hour,
				taikin_min: taikin_min,
				syukkin_flg: syukkin_flg,
				syukkin_kubun: syukkin_kubun
			}, function () {
				now=new Date();now=parseInt(now/1000);
				location.href = tobisaki+"&t="+now;
			});';
@endphp

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac2").accordion('option', 'active', 0);
});
</script>

<script type="text/javascript">

var tobisaki = @json($selfUrl);
@include('admin.operaciones.working.partials.edit-js', ['selectClass' => ' class=\"selectBox\"', 'onDecide' => $onDecide])


</script>
@endsection

@section('content')
<div id="dummy"></div>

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
    <td id="staffName{{ $i }}" class="font-bold whitespace-nowrap"><span title="{!! e($row['staff']->name_kana, false) !!}">{!! e($row['staff']->name, false) !!}</span>
@if ($row['record'])
	{{-- horas que lee creatForm(); aquí y no en las celdas que reemplaza (el legacy las dejaba sueltas en el <tr>) --}}
	<input type="hidden" id="syukkin_hour{{ $i }}" value="{{ $row['in']?->format('H') }}">
	<input type="hidden" id="syukkin_min{{ $i }}" value="{{ $row['in']?->format('i') }}">
	<input type="hidden" id="taikin_hour{{ $i }}" value="{{ $row['out']?->format('H') }}">
	<input type="hidden" id="taikin_min{{ $i }}" value="{{ $row['out']?->format('i') }}">
@endif
    </td>
@if ($row['record'])
    <td id="syukkin_time{{ $i }}" class="whitespace-nowrap">
	{{ $row['in'] ? $hm($row['in']).'('.$hm($row['start']).')' : '' }}
    </td>

    <td id="taikin_time{{ $i }}" class="whitespace-nowrap">
	{{ $row['out'] ? $hm($row['out']).'('.$hm($row['end']).')' : '' }}
    </td>

    <td>{{ $row['sum'] ? number_format($row['sum'], 2) : '' }}</td>

    <td id="gaisyutu_cnt{{ $i }}" class="whitespace-nowrap">{{ $row['breaks'] }}({{ $shop?->break_time }}分)</td>

    <td id="syukkin_flg{{ $i }}">{{ $row['flg'] }}</td>

    <td id="syukkin_kubun{{ $i }}">{{ $row['kubun'] }}</td>

    <td id="btnArea{{ $i }}" class="whitespace-nowrap text-right"><button type="button" class="img_btn ui-btn ui-btn--sm" onclick="creatForm({{ $i }})"><x-ui.icon name="pencil" :size="15" />編集</button></td>
@else
    <td>&nbsp;</td>

    <td>&nbsp;</td>

    <td>&nbsp;</td>

    <td>&nbsp;</td>

    <td>&nbsp;</td>

    <td>&nbsp;</td>

    <td>&nbsp;</td>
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
    'routeName' => 'admin.operaciones.working.day2',
    'params' => ['kensu' => $kensu, 'se_flg' => 1, 'shop_cd' => $shopCd, 'dd' => $dd, 'act' => 'up'],
])
</div>

</div>
@endsection
