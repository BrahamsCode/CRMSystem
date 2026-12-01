{{--
    Legacy: system/category9/yoyaku/pop_calendar.php (年間カレンダー: ventana emergente que cambia el 予約表 de la ventana madre).
    Variables:
      $year      int     año mostrado (`y` o el actual).
      $shop      ?string `shop` de la petición (se arrastra en los enlaces).
      $ctiParams array   [] o ['isCti' => '1', 'tel' => …, 'customerCd' => …] (CTI 電話予約モード).
      $months    array   12 hojas: ['title' => 'Y年n月', 'weeks' => filas de 7 celdas (null o ['day', 'class', 'ymd'])].
      $siteName  string  nombre del sitio (<title>).
    UI moderna (paso 1, S3 en préstamo de S2): x-ui.card; los 12 meses en rejilla responsive con tokens; mismos disp(url),
    enlaces 前/次 (y ± 1 con el CTI) y clases today / selectday / saturday / sunday / weekday.
--}}
@extends('layouts.legacy-popup')

@section('title', '年間カレンダー - ' . $siteName)

@section('css')
<style>
/* 年間カレンダー (UI moderna): solo tokens */
.yc-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 230px), 1fr)); gap: 12px; }
.smallCal { width: 100%; border-collapse: collapse; background: var(--crm-surface); font-variant-numeric: tabular-nums; }
.smallCal th { padding: 6px; border: 1px solid var(--crm-line-strong); background: var(--crm-surface-3); color: var(--crm-ink); font-size: 15px; font-weight: 700; text-align: center; }
.smallCal td { width: 14.28%; border: 1px solid var(--crm-line); text-align: center; font-size: 15px; }
.smallCal td span { display: block; }
.smallCal td a { display: block; padding: 4px 0; color: var(--crm-ink); text-decoration: none; }
.smallCal td a:hover { background: var(--crm-accent-soft); color: var(--crm-accent-soft-fg); }
.saturday a { color: var(--crm-info) !important; }
.sunday a { color: var(--crm-danger) !important; }
.today { background: var(--crm-warning-soft); font-weight: 700; }
.selectday { background: var(--crm-accent); }
.selectday a { color: var(--crm-on-accent) !important; font-weight: 700; }
</style>
@endsection

@section('js')
<script type="text/javascript">

function disp(url){

	if(!window.opener || window.opener.closed){ // メインウィンドウの存在をチェック

		window.alert('メインウィンドウがありません'); // 存在しない場合は警告ダイアログを表示

	}
	else{

		window.opener.location.href = url; // 存在する場合はページを切りかえる

	}

}
</script>
@endsection

@section('content')
<x-ui.card title="年間カレンダー" class="mb-0">
<x-slot:actions>
<button type="button" class="ui-btn ui-btn--sm yearSenni seniLeft" onclick="javascript:location.href={{ \Illuminate\Support\Js::from(route('admin.reservas.pop-calendar', array_merge(['shop' => $shop, 'y' => $year - 1], $ctiParams))) }};"><x-ui.icon name="chevron-left" :size="15" />前</button>
<span class="font-heading text-lg font-semibold tnum">{{ $year }}年</span>
<button type="button" class="ui-btn ui-btn--sm yearSenni seniRight" onclick="javascript:location.href={{ \Illuminate\Support\Js::from(route('admin.reservas.pop-calendar', array_merge(['shop' => $shop, 'y' => $year + 1], $ctiParams))) }};">次<x-ui.icon name="chevron-right" :size="15" /></button>
</x-slot:actions>

<div class="yc-grid">
@foreach ($months as $sheet)
<table class="smallCal"><tr><th colspan="7">{{ $sheet['title'] }}</th></tr>
@foreach ($sheet['weeks'] as $week)
<tr>
@foreach ($week as $cell)
@if ($cell === null)
<td></td>
@else
<td><span class="{{ $cell['class'] }}"><a href="javascript:void" onclick="disp({{ \Illuminate\Support\Js::from(route('admin.reservas.timetable', array_merge(['shop' => $shop, 'd' => $cell['ymd']], $ctiParams))) }})">{{ $cell['day'] }}</a></span></td>
@endif
@endforeach
</tr>
@endforeach
</table>
@endforeach
</div>

<x-slot:footer>
<x-ui.button value="閉じる" onclick="window.close()" class="ml-auto">閉じる</x-ui.button>
</x-slot:footer>
</x-ui.card>
@endsection
