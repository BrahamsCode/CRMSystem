{{--
    Legacy: system/category9/yoyaku/yoyaku_calendar.php (時間選択: franjas del día del empleado con su ocupación).
    Variables:
      $input        array    petición limpia con form2Db (shop, staff, menu[], option_menu[], people…)
      $getData      string   consulta que lleva los datos del flujo (`$getData` del legacy)
      $kijunTime    int      día mostrado (epoch)
      $preKijun     int      día anterior (epoch)
      $nextKijun    int      día siguiente (epoch)
      $dateTitle    string   'Y年m月d日'
      $weekday      string   día de la semana (日…土)
      $shopName     ?string  getShopNameFromCd()
      $staffName    ?string  tb_staff.name
      $menus        Collection  menús elegidos del empleado (name, shoyou_time)
      $ymd          string   'Ymd' del día mostrado
      $day          array    AvailabilityService::day(): slot (?ReservationSlot), rows (n, time, hhmm, plus, status, people, error)
      $slotEditUrl  string   受付日設定 (admin.reservas.slots.edit) con cd= si hay franja (新規設定を行う si no)
--}}
@use('App\Services\Customers\LegacyPlain')
@extends('layouts.legacy-popup')

@section('title', 'トップ -総合業務管理システム-')


@section('js')
<script type="text/javascript">

function yoyakuIni() {
	$(".yoyakuObj").mouseover(function(e){
		$("#popWindow").css("display","block");
		$("#popWindow").css("left",(e.pageX + 2) + "px");
		$("#popWindow").css("top",(e.pageY + 2) + "px");

		$("#ninzu").html( "現在の受付人数：" + $(this).attr("ninzu") + "人" );

	});

	$(".yoyakuObj").mouseout(function(e){
		$("#popWindow").css("display","none");
	});
}

function displayAlert() {
}

function displayAlert2() {
}


$(document).ready(function() {

	//閉じるボタンの挙動
	$(".popCloseBtn").click(function(){

		if ( window == window.parent ) {
			window.close();
		} else {
			window.parent.popUpWinClose("");
		}

	});

});

</script>
@endsection

@section('content')
@php
    $slot = $day['slot'];
    $customerUrl = fn (array $row) => route('admin.reservas.customer-select') . '?' . $getData . '&kijun_time=' . $kijunTime . ($row['plus'] ? '&plus=1' : '') . '&yoyaku_date=' . $ymd . $row['hhmm'];
@endphp
<x-ui.card>
<x-slot:actions>
<x-ui.button variant="ghost" size="sm" icon="chevron-left" :href="route('admin.reservas.create') . '?' . $getData . (($input['kijun_time'] ?? '') !== '' ? '&kijun_time=' . $input['kijun_time'] : '')">メニュー選択に戻る</x-ui.button>
</x-slot:actions>

<div class="flex items-center justify-between gap-3">
<x-ui.button size="sm" class="tsukiNaviBtn" icon="chevron-left" :href="route('admin.reservas.calendar-select') . '?' . $getData . '&kijun_time=' . $preKijun">前へ</x-ui.button>
<p class="text-center font-heading font-bold text-accent-fg"><span class="text-2xl tnum">{{ $dateTitle }}</span> <span class="text-xl">({{ $weekday }})</span></p>
<x-ui.button size="sm" class="tsukiNaviBtn" icon-right="chevron-right" :href="route('admin.reservas.calendar-select') . '?' . $getData . '&kijun_time=' . $nextKijun">次へ</x-ui.button>
</div>

<dl class="choiceMenu wordBreakAll mx-auto my-4 grid max-w-xl grid-cols-[auto_1fr] gap-x-4 gap-y-2 rounded-card border border-line bg-surface2 p-4 text-sm">
	<dt class="font-medium text-muted">お店 / 指名</dt>
	<dd>{{ LegacyPlain::text($shopName) }} / {{ LegacyPlain::text($staffName) }}</dd>
	<dt class="font-medium text-muted">選択メニュー</dt>
	<dd>@foreach ($menus as $menu)【{{ $menu->name }}<span class="text-muted">&nbsp;({{ $menu->shoyou_time }}分)</span>】<br />@endforeach</dd>
	<dt class="font-medium text-muted">受付人数</dt>
	<dd>{{ $input['people'] ?? '' }}人</dd>
</dl>

<x-ui.table class="scheduleTable mx-auto max-w-xl">
	<tr>
	<th scope="row" class="w-24 text-right">設定</th>
	<td>
		<div class="mb-1">
@if (\Illuminate\Support\Facades\Route::has('admin.reservas.slots.edit'))
		<a href="{{ $slotEditUrl }}" class="font-medium text-accent-fg underline">{{ $slot ? '設定内容・予約状況閲覧' : '新規設定を行う' }}</a>
@endif
		</div>
@if ($slot)
		設定最大人数　<strong>{{ $slot->people }}人</strong><br />
		設定時間　<strong class="tnum">{{ \App\Services\Reservations\ReservationSlotService::clock($slot->start_time) }}</strong> ～
		<strong class="tnum">{{ \App\Services\Reservations\ReservationSlotService::clock($slot->end_time) }}</strong>
@endif
	</td>
	</tr>
@foreach ($day['rows'] as $row)
	<tr>
	<th scope="row" class="text-right tnum">{{ $row['time'] }}</th>
	<td>
	<div class="scheBtn flex flex-wrap items-center gap-2">
@if ($slot)
@if ($row['status'] === 'closed')
-
@else
@php
    // ○ 予約可 / × 予約不可・休憩・設備: .yoyakuObj[ninzu] lo lee el JS (popup con el número de reservas)
    $ok = ! in_array($row['status'], ['break', 'setsubi', 'full'], true);
    $label = match ($row['status']) { 'break' => '[休憩・外出]', 'setsubi' => '[' . $row['error'] . ']', 'full' => '[予約不可]', default => '[予約可]' };
    $onclick = match ($row['status']) { 'break' => 'displayAlert2();', 'setsubi', 'full' => 'displayAlert();', default => null };
@endphp
<a href="{{ $customerUrl($row) }}"@if ($onclick) onclick="{{ $onclick }}"@endif class="yoyakuObj inline-flex size-8 items-center justify-center rounded-full border-2 font-bold {{ $ok ? 'border-danger text-danger' : 'border-line-strong text-muted' }}" ninzu="{{ $row['people'] }}" title="{{ $row['people'] }}" aria-label="{{ $label }}">{{ $ok ? '○' : '×' }}</a>
<span class="{{ $ok ? 'font-semibold text-danger' : 'text-info' }}">{{ $label }}</span>
@if ($row['status'] !== 'break')<span>予約人数：<strong class="text-lg tnum">{{ $row['people'] }}</strong>人<small class="text-muted">/最大{{ $slot->people }}人中</small></span>@endif
@endif
@endif
	</div>
	</td>
	</tr>
@endforeach
</x-ui.table>

<div class="mt-4 flex justify-center">
<x-ui.button variant="ghost" value="閉じる" class="popCloseBtn">閉じる</x-ui.button>
</div>
</x-ui.card>

<div id="popWindow" class="absolute z-50 rounded-ctl border border-line bg-surface p-2.5 text-sm shadow-md">
<div id="ninzu"></div>
</div>
@endsection
