{{--
    Legacy: system/category9/yoyaku/staff_works.php (スタッフ施術管理, ventana emergente sin navegación).
    Variables:
      $isMaster  bool       $_SESSION['rank'] == 'master' (muestra el <select> de tiendas).
      $shopCd    ?int       tienda de la pantalla (`shop` si es master, si no la de la sesión).
      $staffCd   ?string    `staff` de la petición (empleado a seleccionar al cargar).
      $shops     Collection tiendas para make_shop_options() (cd, kaishamei); vacía si no es master.
      $shopName  ?string    getShopNameFromCd() de la tienda de sesión (no master).
      $staffWord string     manageWord('スタッフ', 'c9_yoyaku[スタッフ]').
      $saved     bool       recién guardado (act=reg del legacy): mensaje 設定しました。 y recarga de la ventana de origen.
    AJAX: el personal se carga de /system/category9/yoyaku/ajax_staff.php (compartido, ruta legacy pendiente; en el
    legacy era relativa) y los menús de route('admin.reservas.staff-works.menu') (antes ajax_menu.php).
    UI moderna (paso 1, S3 en préstamo de S2): x-ui.card/field; mismos shop_select, #shop, #staff, #mess y #menu (ajax_menu).
--}}
@use('App\Services\Customers\LegacyPlain')
@extends('layouts.legacy-popup')

@section('title', 'スタッフ施術管理')

@section('css')
@include('admin.reservas.settings._estilos')
<style>
.sw-grid { min-width: 560px; }
.sw-grid tr.sw-on > td { background: var(--crm-warning-soft); }
</style>
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {

	$(".ac2").accordion('option', 'active', 0);

	$.ajaxSetup({async: false}); //非同期をfalseにする。

	$("#shop").change(function(){
		shop_cd = $("#shop").val();
		searchStaff(shop_cd);
	});

	$("#staff").change(function(){
		searchMenu();
	});

@if (filled($shopCd))
	setStaff('{{ $shopCd }}', '{{ $staffCd }}');
@elseif (! $isMaster)
	searchStaff('{{ $shopCd }}');
@endif

@if ($saved)
	// El legacy hacía parent.location.reload() también fuera del popup (parent === window → bucle): aquí solo si hay otra ventana
	if ( window.opener ) {
		window.opener.location.reload();
	} else if ( window.parent && window.parent !== window ) {
		parent.location.reload();
	}
@endif

});

function searchStaff(shopCD) {
	if (shopCD=='') {
		$("#staff").html('<option value="">店舗を選択して下さい</option>');
		return;
	} else {
		$("#staff").html('<option value="">Loading...</option>');
		$("#staff").load("/system/category9/yoyaku/ajax_staff.php",{
			shop_cd:shopCD
		});
	}
}

function searchMenu() {
		shopCD = $("#shop").val();
		staffCd = $("#staff").val();
		if (shopCD=='' || staffCd=='') {
			return;
		} else {
			$("#menu").load("{{ route('admin.reservas.staff-works.menu') }}?t={{ now()->timestamp }}",{
				shop_cd:shopCD,
				staff_cd:staffCd,
				_token:"{{ csrf_token() }}"
			});
		}
}

function setStaff(shopCD, staffCD) {
		$("#shop").val(shopCD).change();
		$("#staff").val(staffCD).change();
@if ($saved)
		$("#mess").html('設定しました。').show();
		setTimeout('hideMess()', 2000);
@endif
}

function hideMess() {
		$("#mess").hide().html('');
}
</script>

<script type="text/javascript" src="{{ asset('legacy/system/js/ajaxupload-3.5.js') }}"></script>
@endsection

@section('content')
<x-ui.card :title="$staffWord . '施術管理'" class="mb-0">
<form action="{{ route('admin.reservas.staff-works.update') }}" method="post" name="shop_select" class="form">
@csrf
<x-ui.field :label="$staffWord . 'を選択'" for="staff" class="mb-0">
<div class="flex flex-wrap items-center gap-2">
@if (! $isMaster)
			<span class="font-semibold">{{ LegacyPlain::text($shopName) }}</span><input type="hidden" name="shop" id="shop" value="{{ $shopCd }}" />
@else
			<select name="shop" id="shop" class="ui-select w-auto max-w-full" aria-label="店舗">
			<option value="">▼店舗選択</option>
@foreach ($shops as $shop)
			<option value="{{ $shop->cd }}" >{{ LegacyPlain::text($shop->kaishamei) }}</option>
@endforeach
			</select>
@endif
			<select name="staff" id="staff" class="ui-select w-auto max-w-full">
				<option value="">店舗を選択して下さい</option>
			</select>
</div>
</x-ui.field>

<div id="mess" class="rs-mess mt-4"></div>

<div id="menu" class="mt-4">

</div>

</form>
</x-ui.card>
@endsection
