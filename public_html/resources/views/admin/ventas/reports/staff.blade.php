{{--
    Legacy: system/category1/karute_menu/staff_total.php (スタッフ別集計). El resultado lo carga ajax_staffTotal.php.
    Variables:
      $isMaster         bool              rank master: selector de tiendas
      $shops            Collection<Shop>  opciones de make_shop_options() (solo master)
      $sessionShopCd    ?int              tienda de la sesión (no master)
      $sessionShopName  ?string           su kaishamei
    UI moderna (paso 1, S3 en préstamo de S2): x-ui.card/field/button; sin stafftotal.css (sus reglas, .staffShuukei con
    floats, pasan a una rejilla con tokens). Mismos #shop, #staff, #date1, #date2, #enter y #result.
--}}
@use('App\Services\Customers\LegacyPlain')
@extends('layouts.legacy')

@section('title', 'スタッフ別集計 - ' . $siteName)

@section('menu', 'clientes')

@section('css')
{{-- UI moderna: sin stafftotal.css ni jquery.alerts.css (el puente pinta jAlert); las tres tablas del resultado en rejilla --}}
<style>
.st-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr)); gap: 16px; margin-top: 16px; }
.st-grid .ui-table-wrap { margin: 0; }
.st-sum { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 10px; margin: 0; }
.st-sum > div { padding: 10px 14px; border: 1px solid var(--crm-line); border-radius: var(--crm-radius-ctl); background: var(--crm-surface-2); }
.st-sum dt { font-size: 12px; color: var(--crm-muted); }
.st-sum dd { margin: 2px 0 0; font-size: 20px; font-weight: 800; font-variant-numeric: tabular-nums; }
</style>
<link href="{{ asset('legacy/system/plugin/ui-datepicker/ui.datepicker.css') }}" rel="stylesheet" type="text/css" />
@endsection

@section('js')
<script type="text/javascript" src="{{ asset('legacy/system/plugin/ui-datepicker/ui.datepicker-ja.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/js/jquery.alerts.js') }}"></script>

<script type="text/javascript">
<!--

var t;
$(document).ready(function() {

	$(".ac4").accordion('option', 'active', 0);

	$.ajaxSetup({async: false}); //非同期をfalseにする。

	$("#shop").change(function(){
		shop_cd = $("#shop").val();
		searchStaff(shop_cd);
	});

	$("#enter").click(function(){
		searchStaffTotal();
	});

	$("#date1").datepicker({
		onSelect: function( selectedDate ) {
			var date = $.datepicker.parseDate("yy/mm/dd", selectedDate);
			$( "#date2" ).datepicker( "option", "minDate", date );
			date = new Date(date.getTime() + 60 * 24 * 60 * 60000);
			$( "#date2" ).datepicker( "option", "maxDate", date );
		}
	});

	$("#date2").datepicker({
		dateFormat: "yy/mm/dd",
		onSelect: function( selectedDate ) {
			var date = $.datepicker.parseDate("yy/mm/dd", selectedDate);
			$( "#date1" ).datepicker( "option", "maxDate", date );
			date = new Date(date.getTime() - 60 * 24 * 60 * 60000);
			$( "#date1" ).datepicker( "option", "minDate", date );
		}
	});

@if (! $isMaster)
	searchStaff('{{ $sessionShopCd }}');
@endif

});

function searchStaff(shopCD) {
		if (shopCD=='') {
			$("#staff").html('<option value="">店舗を選択して下さい</option>');
			return;
		} else {
			$("#staff").html('<option value="">Loading...</option>');
			$("#staff").load("{{ route('legacy.ventas.staff-options') }}",{
				shop_cd:shopCD
			});
		}
}

function searchStaffTotal() {
		shopCD = $("#shop").val();
		staffCd = $("#staff").val();
		date1 = $("#date1").val();
		date2 = $("#date2").val();
		if (shopCD=='' || staffCd=='') {
			return;
		} else {
			$("#result").load("{{ route('legacy.ventas.staff-total') }}",{
				shop_cd:shopCD,
				staff_cd:staffCd,
				date1:date1,
				date2:date2
			});
		}
}

-->
</script>
@endsection

@section('content')
<x-ui.card title="スタッフ別集計">
<form action="{{ route('admin.ventas.reports.staff') }}" method="get" name="form1" class="form staffTotalSearchArea">
<div class="grid gap-4">
<x-ui.field label="集計を行うスタッフ" for="staff" class="mb-0">
<div class="flex flex-wrap items-center gap-2">
@if (! $isMaster)
			<span class="font-semibold">{{ LegacyPlain::text($sessionShopName) }}</span><input type="hidden" name="shop" id="shop" value="{{ $sessionShopCd }}" />
@else
			<select name="shop" id="shop" class="ui-select w-auto max-w-full" aria-label="店舗">
			@include('admin.ventas.partials.shop_options', ['selected' => null])
			</select>
@endif
			<select name="staff" id="staff" class="ui-select w-auto max-w-full">
				<option value="">店舗を選択して下さい</option>
			</select>
</div>
</x-ui.field>

<x-ui.field label="集計期間" for="date1" class="mb-0">
<div class="flex flex-wrap items-center gap-2">
	<input type="text" name="date1" value="" id="date1" class="inputM ui-input w-[9em]" autocomplete="off" /><span>～</span><input type="text" name="date2" value="" id="date2" class="inputM ui-input w-[9em]" autocomplete="off" aria-label="終了日" />
	<span class="attention">(最大60日分)</span>
</div>
<p class="mt-1 text-[12px] text-muted">例)2012/01/01～2012/02/29</p>
</x-ui.field>
</div>

<div class="mt-5 flex justify-end border-t border-line pt-4">
<x-ui.button variant="primary" id="enter" name="enter" value="この条件で検索する" icon="search">この条件で検索する</x-ui.button>
</div>
</form>
</x-ui.card>

<div id="result" class="staffTotalResultArea">
</div>
@endsection
