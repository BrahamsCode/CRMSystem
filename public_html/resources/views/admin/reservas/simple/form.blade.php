{{-- Legacy: system/category3/reservation/reserve_new.php (予約新規登録 / 予約登録情報 修正) y la rama «エラーの場合» de
     reserve_new_confirm.php (mismo formulario con los avisos; ahí la fila de teléfono se llama 電話番号 y .contents lleva .form).
     Variables:
       $data         array con el texto tal cual de cada campo (SimpleReservationService::FORM_FIELDS; tel_display = lo escrito)
       $act          'new' | 'up'
       $customer     ?object socio (cd, id, name, email1…) si viene kaiin_cd
       $isMember     bool: hay kaiin_cd (nombre y correo del socio, no editables)
       $shops        Collection tiendas (cd, kaishamei): todas (master) o la de la sesión
       $shopCd       ?int tienda elegida
       $categories   Collection 予約内容 (cd, reserve_cate_name con entidades: {!! !!})
       $staffList    Collection 指名 (cd, name)
       $ninsuFlg, $shimeiFlg  bool: tb_koumoku reserve_people / reserve_nomination visibles
       $canSeeMail   bool: permiso 20-1 (correo del socio) o master
       $fieldErrors  array [campo => texto] (shopcd, name, tel, email, hiduke, ninsuu); vacío en reserve_new.php
       $isConfirm    bool: pintado desde reserve_new_confirm.php
       $siteName     nombre del sitio --}}
@extends('layouts.legacy')

@section('menu', 'promocion')
@section('title', ($act === 'new' ? '予約新規登録' : '予約登録情報 修正') . ' - ' . $siteName)

@section('css')
{{-- inc/cal.php (calendario) --}}
<link type="text/css" rel="stylesheet" href="{{ asset('legacy/system/css/calendar.css') }}" media="all">
@endsection

@section('js')
<script type="text/javascript" src="{{ asset('legacy/system/js/cal/YahhoCal.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/js/cal/GCalHolidays.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/js/cal/yuiloader-dom-event.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/js/cal/calendar-min.js') }}"></script>
<script type="text/javascript">
function format1(id) {
	YahhoCal.format.padZero = true;
	YahhoCal.render(id);
}
</script>

<script type="text/javascript">
$(document).ready(function() {
	$(".ac5").accordion({ collapsible: true , active: false});
	$(".ac5").accordion('option', 'active', 0);
	window.scroll(0,0);
	{{-- <body onLoad="document.forms[0].name.focus();"> --}}
	$("#form1 input#name[type=text]").focus();

	$.ajaxSetup({async: false}); //非同期をfalseにする。

	$("#tb_shop_cd").change(function(){
		send_val = $("#tb_shop_cd").val();
		$("#category_cd").html("<option>Loading...</option>");
		$("#category_cd").load("{{ route('legacy.reservas.simple.options.categories') }}",{
			shop_cd:send_val
		});

		if ($('#category_cd > option').length > 1 ) { // category_cdセレクトボックスのoptio数
			$("#category_disp").show();
		} else {
			$("#category_disp").hide();
		}

		$("#staff_cd").html("<option>Loading...</option>");
		$("#staff_cd").load("{{ route('legacy.reservas.simple.options.staff') }}",{
			shop_cd:send_val
		});
	});
});
</script>
@endsection

@php
    $err = fn (string $key) => array_key_exists($key, $fieldErrors) ? ' class="Ng"' : '';
    $errText = fn (string $key) => array_key_exists($key, $fieldErrors) && $fieldErrors[$key] !== '' ? '<br />' . e($fieldErrors[$key]) : '';
@endphp

@section('content')
<x-ui.card :title="$act === 'new' ? '予約新規登録' : '予約登録情報 修正'">

<form method="post" name="form1" id="form1" action="{{ route('admin.reservas.simple.confirm') }}">
@csrf

<fieldset class="mb-6 min-w-0">
<legend class="mb-3 font-heading text-base font-semibold text-ink">予約情報</legend>
<div class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">

@if ($isMember)
		<div>
		<div class="mb-1 block text-xs font-medium text-muted">会員番号</div>
		<div>{{ $customer?->id }}</div>
	</div>
		<input type="hidden" name="kaiin_cd" id="kaiin_cd" value="{{ $data['kaiin_cd'] }}" />
	

@endif

		<div>
		<div class="mb-1 block text-xs font-medium text-muted"><label for="tb_shop_cd">店舗<em>※</em></label></div>
		<div{!! $err('shopcd') !!}>@if ($shops->count() == 1)
{{ $shops->first()->kaishamei }}
<input type="hidden" name="tb_shop_cd" id="tb_shop_cd" value="{{ $shops->first()->cd }}">
@else
			<select class="max-w-full" name="tb_shop_cd" id="tb_shop_cd">
			<option value="">▼店舗選択</option>
@foreach ($shops as $shop)
<option value="{{ $shop->cd }}" @selected($shopCd === (int) $shop->cd)>{{ $shop->kaishamei }}</option>
@endforeach
			</select>
@endif
		{!! $errText('shopcd') !!}</div>
	</div>


		<div>
		<div class="mb-1 block text-xs font-medium text-muted"><label for="name">名前<em>※</em></label></div>
		<div{!! $err('name') !!}>@if ($isMember)
		{{ $customer?->name }}
		<input type="hidden" name="name" id="name" value="{{ $customer?->name }}" />
@else
		<input type="text" name="name" id="name" class="inputL" value="{{ $data['name'] }}" />
@endif
		{!! $errText('name') !!}</div>
	</div>


		<div>
		<div class="mb-1 block text-xs font-medium text-muted"><label for="tel">{{ $isConfirm ? '電話番号' : '携帯電話番号' }}<em>※</em></label></div>
		<div{!! $err('tel') !!}><input type="text" name="tel" id="tel" class="inputL" value="{{ $data['tel_display'] ?? $data['tel'] }}" />
			{!! $errText('tel') !!}</div>
	</div>


		<div>
		<div class="mb-1 block text-xs font-medium text-muted"><label for="email">メールアドレス<em>※</em></label></div>
		<div{!! $err('email') !!}>@if ($isMember)
		{{ $canSeeMail ? $customer?->email1 : '**********' }}
		<input type="hidden" name="email" id="email" value="{{ $customer?->email1 }}" />
@else
		<input type="text" name="email" id="email" class="inputL" value="{{ $data['email'] }}" />
@endif
		{!! $errText('email') !!}</div>
	</div>


		<div>
		<div class="mb-1 block text-xs font-medium text-muted"><label for="hiduke">予約年月日<em>※</em></label></div>
		<div{!! $err('hiduke') !!}><input type="text" name="hiduke" id="hiduke" class="inputM" maxlength="10" onclick="format1(this.id);" value="{{ $data['hiduke'] }}" />(例: 2009/12/01)
		{!! $errText('hiduke') !!}</div>
	</div>


		<div>
		<div class="mb-1 block text-xs font-medium text-muted">時間<em>※</em></div>
		<div><select class="max-w-full" name="hour1" id="hour1">
@for ($i = 0; $i < 24; $i++)
@php $dispHour = sprintf('%02d', $i); @endphp
			<option value="{{ $dispHour }}" @selected($data['hour1'] === $dispHour)>{{ $dispHour }}</option>
@endfor
			</select>時
			<select class="max-w-full" name="min1" id="min1">
@for ($i = 0; $i < 6; $i++)
@php $dispMin = $i == 0 ? '00' : (string) ($i * 10); @endphp
			<option value="{{ $dispMin }}" @selected($data['min1'] === $dispMin)>{{ $dispMin }}</option>
@endfor
			</select>分</div>
	</div>


@if ($ninsuFlg)
		<div>
		<div class="mb-1 block text-xs font-medium text-muted"><label for="ninsuu">予約人数</label></div>
		<div{!! $err('ninsuu') !!}><input type="text" name="ninsuu" id="ninsuu" class="inputS" maxlength="3" value="{{ $data['ninsuu'] }}" />人
		{!! $errText('ninsuu') !!}</div>
	</div>

@endif

	<div id="category_disp" class="col-span-full grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2" @if ($categories->isEmpty()) style="display:none" @endif>
		
	<div>
		<div class="mb-1 block text-xs font-medium text-muted"><label for="category_cd">予約内容</label></div>
		<div><select class="max-w-full" name="category_cd" id="category_cd">
			<option value="">選択して下さい</option>
{{-- reserve_cate_name se guarda con entidades (get_form2): sin escapar, como el legacy --}}
@foreach ($categories as $category)
<option value="{{ $category->cd }}" @selected($data['category_cd'] === (string) $category->cd)>{!! $category->reserve_cate_name !!}</option>
@endforeach
			</select></div>
	</div>
</div>


@if ($shimeiFlg)
		<div>
		<div class="mb-1 block text-xs font-medium text-muted"><label for="staff_cd">指名</label></div>
		<div><select class="max-w-full" name="staff_cd" id="staff_cd">
@if ($staffList->isEmpty())
<option value="">登録されていません</option>
@else
<option value="">選択して下さい</option>
@foreach ($staffList as $member)
<option value="{{ $member->cd }}" @selected($data['staff_cd'] === (string) $member->cd)>{{ $member->name }}</option>
@endforeach
@endif
			</select></div>
	</div>

@endif

</div>
</fieldset>

<div class="flex justify-center pt-2">
<input type="hidden" name="act" id="act" value="{{ $act }}">
<input type="hidden" name="reserve_cd" id="reserve_cd" value="{{ $data['reserve_cd'] }}">
<x-ui.button variant="primary" type="submit" name="enter" id="enter" value="この内容で予約する" icon="check">この内容で予約する</x-ui.button>
</div>

</form>
</x-ui.card>
@endsection
