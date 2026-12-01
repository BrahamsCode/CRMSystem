{{--
    Legacy: system/category9/yoyaku/yoyaku_uketsuke_day.php (受付日設定, ventana emergente sin yoyaku_navi).
    Variables:
      $slot          ?ReservationSlot  franja que se edita (?cd=) o null en el alta (?staff=&yoyaku_date=)
      $staffName     string            tb_staff.name
      $staffCd       int               tb_staff.cd
      $shopCd        ?int              tb_staff.shop_cd
      $staffLabel    string            manageWord('スタッフ名', 'c9_yoyaku[スタッフ]')
      $displayDate   string            'YYYY年MM月DD日(曜) '
      $config        ?ReservationConfig  tb_yoyaku_config de la tienda (horario 'HH:MM')
      $start, $end   ?array            ['HH', 'MM'] de la franja (null en el alta)
      $getData       ?string           consulta para volver a 時間選択 (solo si llegan kijun_time y yoyaku_date)
      $isIpad        bool              User-Agent con iPad
      $reservations  ?LengthAwarePaginator<Reservation>  予約者一覧 (con customer_name); null en el alta
      $pageQuery     array             parámetros de la petición sin page/kensu (para la paginación)
    UI moderna (S4 en préstamo de S2): x-ui.card/field/table/empty; sin el min-width de 500 px del #container; mismos
    form1/form2, names, #mess, #revise (submitChk), delbtn (submitChk2) y #ipad_window_close.
--}}
@use('App\Services\Customers\LegacyPlain')
@extends('layouts.legacy-popup')

@section('title', '予約項目管理')

@section('js')
@include('admin.reservas.slots.partials.form_js')

<script type="text/javascript">

function submitChk2 () {
	jConfirm ( "この日の予約受付を削除してもよろしいですか？\n\n削除しない場合は['キャンセル']ボタンを押して下さい", "予約受付削除", function(ret) {
		if (ret) document.form2.submit();
	});
}

function hideMess() {
		$("#mess").hide().html('');
}

$(document).ready(function() {
@if (request('lastact') == 'reg')
@if ($isIpad)
	window.opener.location.reload();
@endif
	$("#mess").html('設定更新しました。').show();
	setTimeout('hideMess()', 2000);
	if (typeof(window.parent.popUpWinReloadClose) != "undefined") window.parent.popUpWinReloadClose(''); // 存在する場合はページを切りかえる
@endif

@if (($slot?->start_break_time ?? '') != '')
	var startHourList = {{ \Illuminate\Support\Js::from((string) $slot->start_break_time) }}.split("<>");
	var endHourList = {{ \Illuminate\Support\Js::from((string) $slot->end_break_time) }}.split("<>");
	for (var i=0; i<startHourList.length; i++) {
		addBreakTime(startHourList[i], endHourList[i]);
	}
@endif
});

</script>
@endsection

@section('content')
<div id="mess" class="mb-3 rounded-ctl bg-warning-soft px-3 py-2 text-center font-semibold text-warning" style="display:none;" role="status"></div>

@if ($isIpad)
<div class="mb-3 text-right">
	<button type="button" id="ipad_window_close" class="ui-btn ui-btn--sm" ontouchstart="window.opener.location.reload();window.close();">閉じる</button>
</div>
@endif

<form method="post" name="form1" id="form1" class="form" action="{{ route('admin.reservas.slots.store') }}">
@csrf
<x-ui.card title="受付日設定" description="受付日登録情報">
@if ($getData !== null && Route::has('admin.reservas.calendar-select'))
<x-slot:actions>
<a href="{{ route('admin.reservas.calendar-select') }}?{{ $getData }}" class="ui-btn ui-btn--ghost ui-btn--sm">&lt;&lt;時間設定に戻る</a>
</x-slot:actions>
@endif

<dl class="mb-4 grid grid-cols-[auto_1fr] gap-x-6 gap-y-1 text-sm">
	<dt class="text-muted">{{ $staffLabel }}</dt><dd>{{ LegacyPlain::text($staffName) }}</dd>
	<dt class="text-muted">予約日</dt><dd class="tnum">{{ $displayDate }}</dd>
</dl>

@include('admin.reservas.slots.partials.time_rows', ['isNew' => ! filled(request('cd')), 'people' => $slot?->people])

<x-slot:footer>
<input type="hidden" name="shop" value="{{ $shopCd }}" />
<input type="hidden" name="staff" value="{{ $staffCd }}" />
<input type="hidden" name="menu" value="{{ is_scalar(request('menu')) ? request('menu') : '' }}" />
@if (request()->has('kijun_time'))
<input type="hidden" name="kijun_time" value="{{ request('kijun_time') }}" />
<input type="hidden" name="getData" value="{{ $getData }}" />
@endif
@if (request()->has('yoyaku_date'))
<input type="hidden" name="yoyaku_date" value="{{ request('yoyaku_date') }}" />
@endif
@if (filled(request('cd')))
<input type="hidden" name="act" id="act" value="up" />
<input type="hidden" name="cd" id="cd" value="{{ $slot?->cd }}" />
<x-ui.button variant="primary" name="enter" id="revise" value="この内容で修正する" onclick="submitChk();">この内容で修正する</x-ui.button>
@else
<input type="hidden" name="act" id="act" value="new" />
<x-ui.button variant="primary" name="enter" id="revise" value="この内容で登録する" onclick="submitChk();">この内容で登録する</x-ui.button>
@endif
</x-slot:footer>
</x-ui.card>
</form>

@if ($slot !== null)
@if ($reservations->total() > 0)
<x-ui.card title="予約者一覧" flush>
<x-ui.table>
	<x-slot:head><tr>
		<th scope="col">名前</th>
		<th scope="col">電話番号</th>
		<th scope="col" class="w-20">開始時間</th>
		<th scope="col" class="w-20">終了時間</th>
		<th scope="col" class="is-num w-20">受付人数</th>
	</tr></x-slot:head>
@foreach ($reservations as $row)
	<tr>
		<td class="whitespace-nowrap">{{ $row->customer_name }}</td>
		<td class="tnum whitespace-nowrap">{{ $row->tel }}</td>
		<td class="tnum">{{ \App\Services\Reservations\ReservationSlotService::clock($row->start_time) }}</td>
		<td class="tnum">{{ \App\Services\Reservations\ReservationSlotService::clock($row->end_time) }}</td>
		<td class="is-num tnum whitespace-nowrap">{{ $row->people }}人</td>
	</tr>
@endforeach
</x-ui.table>
</x-ui.card>

@include('admin.reservas.slots.partials.page_control', ['paginator' => $reservations, 'params' => $pageQuery])
@else
<x-ui.card>
<x-ui.empty title="現在登録データがありません。">
<form method="post" name="form2" id="form2" class="form" action="{{ route('admin.reservas.slots.destroy', $slot->cd) }}">
@csrf
@method('DELETE')
<input type="hidden" name="act" value="delete" />
<input type="hidden" name="cd" value="{{ $slot->cd }}" />
<x-ui.button variant="danger" icon="trash" name="delbtn" value="予約受付を削除する" onclick="return submitChk2();">予約受付を削除する</x-ui.button>
</form>
</x-ui.empty>
</x-ui.card>
@endif
@endif
@endsection
