{{-- Legacy: system/category5/working/work_list.php (勤怠一覧 del día).
     UI moderna (x-ui.*, 2026-12-01): mismos ids, formularios y creatForm(); 編集 y 戻る son botones (antes GIF).
     Cambios: 決定 envía un POST con CSRF a work_list_update (el legacy navegaba con GET); se quita la rama Flash
     (AdobeAIR) de la descarga CSV; 戻る es un GET al calendario; la salida sin redondeo calculado se pinta "()"
     (el legacy pintaba la hora de epoch 0).
     Variables: $rows (WorkTimeService::dayRows), $shop, $day, $dd, $shopCd, $kensu, $page, $total, $from, $pager --}}
@extends('layouts.legacy')

@section('menu', 'operaciones')

@section('title', '勤怠一覧 - '.($siteName ?? ''))

@php
    $hm = fn ($t) => $t?->format('H:i');
    $updateUrl = route('admin.operaciones.working.update', ['page' => $page, 'shop_cd' => $shopCd, 'dd' => $dd, 'kensu' => $kensu]);
    // 決定: el legacy hacía location.href = tobisaki (GET que escribía); aquí POST con CSRF
    $onDecide = <<<'JS'
			tobisaki += "&scd="+staff_cd+"&sh="+syukkin_hour+"&sm="+syukkin_min+"&th="+taikin_hour+"&tm="+taikin_min+"&sf="+encodeURIComponent(syukkin_flg)+"&sk="+encodeURIComponent(syukkin_kubun);
			// POST con CSRF (el legacy hacía location.href = tobisaki)
			$('<form method="post"></form>').attr('action', tobisaki)
				.append($('<input type="hidden" name="_token">').val($('meta[name="csrf-token"]').attr('content')))
				.appendTo('body').trigger('submit');
JS;
@endphp

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac2").accordion('option', 'active', 0);
});
</script>

<script type="text/javascript">

var tobisaki = @json($updateUrl);
@include('admin.operaciones.working.partials.edit-js', ['selectClass' => '', 'onDecide' => $onDecide])

//表示件数の制御

function kensuSet(parts){
	document.form_search.kensu.value = parts.value;
	document.form_search.submit();
}

</script>
@endsection

@section('content')
<form method="post" name="form_search" id="form_search" class="displayNone" action="{{ route('admin.operaciones.working.day') }}">
@csrf
<input type="hidden" name="kensu" id="kensu" value="{{ $kensu }}" />
<input type="hidden" name="page" id="page" value="{{ $page }}" />
<input type="hidden" name="shop_cd" id="shop_cd" value="{{ $shopCd }}" />
<input type="hidden" name="dd" id="coupon_kubun" value="{{ $dd }}" />
<input type="hidden" name="act" id="act" value="up" />
</form>

<x-ui.page-header title="勤怠一覧">
@if (count($rows) > 0)
<p class="ui-page-header__desc"><span class="attention">{{ $day->year }}年{{ $day->month }}月{{ $day->day }}日<BR>{{ $from + 1 }}件～{{ min($from + $kensu, $total) }}件目/{{ $total }}件中</span></p>
@endif
</x-ui.page-header>

<div class="form">
@if (count($rows) > 0)
<div class="ui-toolbar">
<x-ui.field label="表示件数" for="kensu_act" class="maxListLength grow-0 basis-auto">
<select name="kensu_act" id="kensu_act" class="selectBox ui-select w-auto" onchange="kensuSet(this)"><option value="2" >2</option>
@foreach ([10, 20, 30, 40, 50] as $n)
<option value="{{ $n }}" {{ $kensu === $n ? 'selected' : '' }}>{{ $n }}</option>
@endforeach
</select>
</x-ui.field>
<div class="ui-toolbar__actions">
<form method="post" name="koushin_form" id="koushin_form" action="{{ route('admin.operaciones.working.day') }}">
@csrf
<input type="hidden" name="shop_cd" id="shop_cd" value="{{ $shopCd }}" />
<input type="hidden" name="dd" id="dd" value="{{ $dd }}" />
<input type="submit" name="input1" id="input1" class="ui-btn" value="更新する" />
</form>
<form action="/system/category5/working/csv_download.php" method="post">
@csrf
<input type="hidden" name="titleflg" value="1">
<input type="hidden" name="flg" value="upload">
<input type="hidden" name="dd" value="{{ $dd }}">
<input type="hidden" name="shop_cd" value="{{ $shopCd }}">
<input type="hidden" name="exp" value="ＣＳＶダウンロード" />
<input type="submit" name="enter" id="enter" class="btn ui-btn" value="この条件でCSV出力する" />
</form>
</div>
</div>

<div class="ui-table-wrap">
<table class="ui-table">
<thead>
  <tr>
    <th scope="col">スタッフID</th>
    <th scope="col">名前</th>
    <th scope="col">出勤時間</th>
    <th scope="col">退勤時間</th>
    <th scope="col">勤務時間</th>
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
	{{ $row['in'] ? $hm($row['in']).($row['start'] ? '('.$hm($row['start']).')' : '') : '' }}
    </td>

    <td id="taikin_time{{ $i }}" class="whitespace-nowrap">
	{{ $row['out'] ? $hm($row['out']).'('.$hm($row['end']).')' : '' }}
    </td>

    <td class="whitespace-nowrap">{{ $row['sum'] ? number_format($row['sum'], 1) : '' }}　時間</td>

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
    'routeName' => 'admin.operaciones.working.day',
    'params' => ['shop_cd' => $shopCd, 'dd' => $dd, 'act' => 'up', 'kensu' => $kensu],
])
</div>

</div>
@endsection
