{{-- Legacy: system/category1/inc/karute_frm.php (incluido por karute_new.php y karute_update.php): カルテ 新規登録.
     Variables:
       $popup              bool: ventana emergente (sin menú), versión inc/ del legacy
       $siteName           nombre del sitio para el <title>
       $customer           Customer (cd, id, name)
       $karte              Karte|null: la カルテ que se edita (null = alta)
       $data               array: tb_shop_cd, hiduke (Y/m/d), tb_sejutsu_cate_cd, comment (texto ya pasado por get_form())
       $fieldErrors        array campo => mensaje del legacy (tb_shop_cd, hiduke, tb_sejutsu_cate_cd)
       $shops              array cd => kaishamei (disp_flg <> 9; sin master solo la de la sesión)
       $fixedShop          bool: una sola tienda o sin master → nombre + campo oculto en vez de selector
       $serviceCategories  array cd => name de tb_sejutsu_cate de la tienda elegida (o de todas)
       $hidden             array: lo recibido que el legacy reenviaba como oculto ($form_content: kaiin_cd, tab, page, wintype…)
       $karuteCd           int|string|null: カルテ (campo karute_cd)
     UI moderna (paso 1, S4 en préstamo de S2): x-ui.card/field; mismos campos, ids (#tb_shop_cd → #tb_sejutsu_cate_cd por
     AJAX, #hiduke con YahhoCal, #send, back_btn) y la marca .Ng + p.m0 del legacy (puente), como las vistas de S2.
     calendar.css es el CSS del widget YahhoCal (UI-MODERNA §2: se queda hasta que el módulo lo sustituya). --}}
@extends(($popup ?? false) ? 'layouts.legacy-popup' : 'layouts.legacy')

@section('menu', 'clientes')
{{-- El legacy pone 「新規登録」 también al modificar ($mode fijo en karute_update.php) --}}
@section('title', 'カルテ 新規登録 - ' . $siteName)

@section('js')
{{-- inc/cal.php (calendario) --}}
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

<link type="text/css" rel="stylesheet" href="{{ asset('legacy/system/css/calendar.css') }}" media="all">

@include('admin.clientes.partials.ac')

<script type="text/javascript">
$(document).ready(function() {

	$(".ac4").accordion('option', 'active', 0);

	$.ajaxSetup({async: false}); //非同期をfalseにする。

	$("#tb_shop_cd").change(function(){
		send_val = $("#tb_shop_cd").val();
		$("#tb_sejutsu_cate_cd").html("<option>Loading...</option>");
		// URL del legacy (inc/ajax_category.php): el JS la llamaba relativa a inc/
		$("#tb_sejutsu_cate_cd").load("{{ url('system/category1/inc/ajax_category.php') }}",{
			shop_cd:send_val
		});
	});
});
</script>
@endsection

@php
    $ng = fn (string $field) => isset($fieldErrors[$field]) ? ' class="Ng"' : '';
    $shopCd = (string) ($data['tb_shop_cd'] ?? '');
    $sejutsuCd = (string) ($data['tb_sejutsu_cate_cd'] ?? '');
    $action = $karte
        ? route('admin.clientes.kartes.update', [$customer->cd, $karte->cd])
        : route('admin.clientes.kartes.store', $customer->cd);
@endphp

@section('content')
<form method="post" name="form1" id="form1" class="form" action="{{ $action }}">
@csrf
@if ($karte)
@method('PUT')
@endif
<x-ui.card title="カルテ 新規登録" class="max-w-3xl">

<dl class="mb-4 grid grid-cols-[auto_1fr] gap-x-6 gap-y-1 text-sm">
	<dt class="text-muted">顧客ID</dt><dd class="tnum">{{ $customer->id }}</dd>
	<dt class="text-muted">顧客名</dt><dd>{{ $customer->name }}</dd>
</dl>

<x-ui.field label="店舗" for="tb_shop_cd" required>
	<div{!! $ng('tb_shop_cd') !!}>
	@if ($fixedShop)
	@php $firstShopCd = array_key_first($shops); @endphp
	<p class="py-2">{{ $shops[$firstShopCd] ?? '' }}</p>
	<input type="hidden" name="tb_shop_cd" id="tb_shop_cd" value="{{ $firstShopCd }}">
	@else
	<select name="tb_shop_cd" id="tb_shop_cd" class="ui-select">
	<option value="">▼店舗選択</option>
@foreach ($shops as $cd => $name)
<option value="{{ $cd }}" @selected($shopCd === (string) $cd)>{{ $name }}</option>
@endforeach
	</select>
	@endif
	@isset($fieldErrors['tb_shop_cd'])<p class="m0">{{ $fieldErrors['tb_shop_cd'] }}</p>@endisset
	</div>
</x-ui.field>

<x-ui.field label="受付年月日" for="hiduke" required help="(例: 2009/12/01)">
	<div{!! $ng('hiduke') !!}>
	<input type="text" name="hiduke" id="hiduke" class="ui-input max-w-48" maxlength="10" inputmode="numeric" onclick="format1(this.id);" value="{{ $data['hiduke'] ?? '' }}" />
	@isset($fieldErrors['hiduke'])<p class="m0">{{ $fieldErrors['hiduke'] }}</p>@endisset
	</div>
</x-ui.field>

<x-ui.field label="施術" for="tb_sejutsu_cate_cd" required>
	<div{!! $ng('tb_sejutsu_cate_cd') !!}>
	<select name="tb_sejutsu_cate_cd" id="tb_sejutsu_cate_cd" class="ui-select">
	<option value="">▼施術選択</option>@foreach ($serviceCategories as $cd => $name)<option value="{{ $cd }}" @selected($sejutsuCd === (string) $cd)>{!! $name !!}</option>@endforeach{{-- name guardado con get_form2() --}}
	</select>
	@isset($fieldErrors['tb_sejutsu_cate_cd'])<p class="m0">{{ $fieldErrors['tb_sejutsu_cate_cd'] }}</p>@endisset
	</div>
</x-ui.field>

<x-ui.field label="備考" for="comment">
	<textarea name="comment" id="comment" rows="8" class="ui-textarea">{{ $data['comment'] ?? '' }}</textarea>
</x-ui.field>

<x-slot:footer>
@foreach ($hidden as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
<input type="hidden" name="karute_cd" id="cd" value="{{ $karuteCd }}" />
<input type="hidden" name="act" id="act" value="up" />
<x-ui.button variant="ghost" name="dummy_back_input" id="dummy_back_input" icon="chevron-left" value="戻る" onclick="document.back_btn.submit()" class="mr-auto">戻る</x-ui.button>
<x-ui.button variant="primary" type="submit" name="send" id="send" value="この内容で登録する">この内容で登録する</x-ui.button>
</x-slot:footer>
</x-ui.card>
</form>
{{-- 戻る: la ficha (en el legacy, POST a customer_detail.php con los mismos ocultos) --}}
<form name="back_btn" id="back_btn" action="{{ route('admin.clientes.show', $customer->cd) }}" method="get" class="hidden">
@foreach ($hidden as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach

<input type="hidden" name="karute_cd" id="cd" value="{{ $karuteCd }}" />
<input type="hidden" name="from" id="from" value="reg">
<input type="submit" name="enter" id="enter" class="btn" value="戻る">
</form>
@endsection
