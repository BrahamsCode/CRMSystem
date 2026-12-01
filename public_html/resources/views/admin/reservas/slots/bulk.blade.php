{{--
    Legacy: system/category9/yoyaku/yoyaku_multi_uketsuke_day.php (受付日設定 de varios días; el legacy pone
    inc/header.php sin menú lateral: aquí layouts.legacy-popup como el resto de pantallas de 予約管理).
    Variables:
      $days    Collection<array{value: string, weekday: ?string}>  días elegidos en スタッフ別予約表 ('Y/m/d')
      $shopCd  ?int                 tienda (?shop=; si no es master y no viene, la de la sesión)
      $config  ?ReservationConfig   tb_yoyaku_config de la tienda (horario 'HH:MM')
    Parámetros que se reenvían tal cual: staff, d, bd.
    UI moderna (S4 en préstamo de S2): x-ui.card/field; sin el min-width de 500 px; mismos form1, names y #revise (submitChk).
--}}
@extends('layouts.legacy-popup')

@section('title', '予約項目管理')

@section('js')
@include('admin.reservas.slots.partials.form_js')
@endsection

@section('content')
<form method="post" name="form1" id="form1" class="form" action="{{ route('admin.reservas.slots.bulk.store') }}">
@csrf
<x-ui.card title="受付日設定" description="受付日登録情報">
@if (Route::has('admin.reservas.timetable.staff'))
<x-slot:actions>
<a href="{{ route('admin.reservas.timetable.staff', ['shop' => request('shop'), 'staff' => request('staff'), 'd' => request('d')]) }}" class="ui-btn ui-btn--ghost ui-btn--sm">&lt;&lt;戻る</a>
</x-slot:actions>
@endif

<x-ui.field label="予約日">
	<ul class="flex flex-wrap gap-2 py-1">
@foreach ($days as $day)
		<li class="ui-badge ui-badge--plain tnum">{{ $day['value'] }}({{ $day['weekday'] }})</li>
@endforeach
	</ul>
</x-ui.field>

@include('admin.reservas.slots.partials.time_rows', ['isNew' => true, 'start' => null, 'end' => null, 'people' => null])

<x-slot:footer>
<input type="hidden" name="act" id="act" value="reg" />
@foreach ($days as $day)
<input type="hidden" name="days[]" value="{{ $day['value'] }}" />
@endforeach
<input type="hidden" name="shop" value="{{ $shopCd }}" />
<input type="hidden" name="staff" value="{{ request('staff') }}" />
<input type="hidden" name="d" value="{{ request('d') }}" />
<input type="hidden" name="bd" value="{{ request('bd') }}" />
<x-ui.button variant="primary" name="enter" id="revise" value="この内容で登録する" onclick="submitChk();">この内容で登録する</x-ui.button>
</x-slot:footer>
</x-ui.card>
</form>
@endsection
