{{--
	ポイント集計 — legacy: system/category3/point/point_aggregate.php
	Mismo HTML y JS en línea; el AJAX va a la URL literal del legacy (ajax_point_aggregate.php), con el CSRF del layout.
	UI moderna (paso 1): x-ui.card/field/button; mismo #result por AJAX, cada tabla con su propio scroll.
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', 'ポイント集計 - ' . $siteName)

@section('css')
<link href="{{ asset('legacy/system/plugin/ui-datepicker/ui.datepicker.css') }}" rel="stylesheet" type="text/css" />
<style>
/* UI moderna: cada tabla con su propio scroll horizontal (la página no se desborda) */
#result .tableWrapper { max-width: 100%; overflow-x: auto; overflow-y: hidden; border: 1px solid var(--crm-line); border-radius: var(--crm-radius-ctl); }
#result .h3Title { margin: 16px 0 8px; font-weight: 700; color: var(--crm-ink); }
#result hr { border: 0 !important; border-top: 1px solid var(--crm-line) !important; }
#result table { width: auto; min-width: 100%; margin: 0; }
#result table th { font-size: 11px; min-width: 80px; text-align: center; width: 80px; }
#result table th:first-child { width: 180px; }
#result table td { font-size: 11px; overflow-wrap: anywhere; }
#result table td:first-child { display: table-cell; max-width: 180px; }
</style>
@endsection

@section('js')
<script type="text/javascript" src="{{ asset('legacy/system/plugin/ui-datepicker/ui.datepicker-ja.js') }}"></script>
<script type="text/javascript">
<!--
$(document).ready(function() {

	$(".ac13").accordion('option', 'active', 0);

	$("#enter").click(function(){
		getResults();
	});

	$("#startDate").datepicker({
		onSelect: function( selectedDate ) {
			var date = $.datepicker.parseDate("yy/mm/dd", selectedDate);
			$( "#endDate" ).datepicker( "option", "minDate", date );
		}
	});

	$("#endDate").datepicker({
		onSelect: function( selectedDate ) {
			var date = $.datepicker.parseDate("yy/mm/dd", selectedDate);
			$( "#startDate" ).datepicker( "option", "maxDate", date );
		}
	});

	$('#clearBtn').click(function(){
		$('#startDate, #endDate').val('');
	})

});

function getResults() {
	var sendData = $('#form1').serialize();
	$('#result').empty();
	$.ajax({
		type: "POST",
		dataType: "json",
		url: "{{ route('legacy.promocion.point.ajax_point_aggregate') }}",
		data: sendData,
		success: function(resp){
			if ( resp.status == "ok" ) {
				renderAggregate(resp.data);
			} else {
				var errorMsg = (resp.errorMsg) ? resp.errorMsg : '予期しないエラーが発生しました。';
				alert(errorMsg);
			}
		},
		error: function() {
			alert('Error');
		}
	});
}

function renderAggregate(data) {

	var innerHtml = '';

	aggData = data.result;
	innerHtml += '<hr style="border: 1px solid #cccccc;">';
	innerHtml += '<p class="MT10 MB10">集計期間： ';
	if (data.startDate == '' && data.endDate == '') innerHtml += '未設定';
	else innerHtml += data.startDate + ' ～ ' + data.endDate;
	innerHtml += '</p>';

	if ( aggData && typeof(aggData) == 'object' && aggData.length > 0 ) {

		// ----------------------------------------------------------
		// 付与ポイント
		var grandTotal = 0;
		var totals = new Array(0,0,0,0,0,0,0,0,0,0);
		var acquireTable = '';

		acquireTable += '<p class="h3Title">付与ポイント</p>';
		acquireTable += '<div class="tableWrapper MB30">';
		acquireTable += '<table class="tableBox2" style="table-layout:fixed;">';
		acquireTable += '<tr>';
		acquireTable += '<th style="min-width:120px;max-width:none;">店舗名</th>';
		acquireTable += '<th>会員登録(CRM)</th>';
		acquireTable += '<th>会員登録(マイコレ)</th>';
		acquireTable += '<th>会員登録(紹介)</th>';
		acquireTable += '<th>来店</th>';
		acquireTable += '<th>紹介</th>';
		acquireTable += '<th>毎日ログイン</th>';
		acquireTable += '<th>プッシュ</th>';
		acquireTable += '<th>会計</th>';
		acquireTable += '<th>手動調整</th>';
		acquireTable += '<th>その他</th>';
		acquireTable += '<th>小計</th>';
		acquireTable += '</tr>';

		for ( var i = 0; i < aggData.length; i++ ) {
			var shopTotal = 0;
			var t = new Array(0,0,0,0,0,0,0,0,0,0); // デフォルト値
			var shopName = aggData[i].name;

			acquireTable += '<tr>';
			acquireTable += '<td>' + shopName + '</td>';
			if ( aggData[i].point ) {
				if ( aggData[i].point.acquire ) {
					for ( key in aggData[i].point.acquire ) {
						var qty = aggData[i].point.acquire[key];
						if ( key == 'crm:newRegist' ) t[0] += qty;
						else if ( key == 'mycolle:newRegist' ) t[1] += qty;
						else if ( key == 'mycolle:signUp' ) t[2] += qty;
						else if ( key == 'mycolle:checkIn' ) t[3] += qty;
						else if ( key == 'mycolle:introduce' ) t[4] += qty;
						else if ( key == 'mycolle:dailyLogin' ) t[5] += qty;
						else if ( key == 'mycolle:push' ) t[6] += qty;
						else if ( key == 'accounting' ) t[7] += qty;
						else if ( key == 'adjust' ) t[8] += qty;
						else t[9] += qty; // その他

						shopTotal += qty;
					}
				}
			}

			for ( k in t ) {
				totals[k] += t[k];
				grandTotal += t[k];
				acquireTable += '<td style="text-align:right;">' + numberFormat(t[k]) + '</td>';
			}

			acquireTable += '<td style="text-align:right;">' + numberFormat(shopTotal) + '</td>';
			acquireTable += '</tr>';
		}

		acquireTable += '<tr>';
		acquireTable += '<td>合計</td>';
		for ( k in totals ) {
			acquireTable += '<td style="text-align:right;">' + numberFormat(totals[k]) + '</td>';
		}
		acquireTable += '<td style="text-align:right;">' + numberFormat(grandTotal) + '</td>';
		acquireTable += '</tr>';
		acquireTable += '</table>';
		acquireTable += '</div>';
		// ----------------------------------------------------------


		// ----------------------------------------------------------
		// 使用ポイント表
		var grandTotal = 0;
		var totals = new Array(0,0,0,0);
		var useTable = '';
		useTable += '<p class="h3Title">使用ポイント</p>';
		useTable += '<div class="tableWrapper">';
		useTable += '<table class="tableBox2" style="table-layout:fixed;">';
		useTable += '<tr>';
		useTable += '<th style="min-width:120px;max-width:none;">店舗名</th>';
		useTable += '<th>クーポン変換</th>';
		useTable += '<th>会計</th>';
		useTable += '<th>手動調整</th>';
		useTable += '<th>その他</th>';
		useTable += '<th>小計</th>';
		useTable += '</tr>';

		for ( var i = 0; i < aggData.length; i++ ) {
			var shopTotal = 0;
			var t = new Array(0,0,0,0); // デフォルト値
			var shopName = aggData[i].name;

			useTable += '<tr>';
			useTable += '<td>' + shopName + '</td>';
			if ( aggData[i].point ) {
				if ( aggData[i].point.use ) {
					for ( key in aggData[i].point.use ) {
						var qty = aggData[i].point.use[key];
						if ( key == 'mycolle:couponChange' ) t[0] += qty;
						else if ( key == 'accounting' ) t[1] += qty;
						else if ( key == 'adjust' ) t[2] += qty;
						else t[3] += qty; // その他

						shopTotal += qty;
					}
				}
			}

			for ( k in t ) {
				totals[k] += t[k];
				grandTotal += t[k];
				useTable += '<td style="text-align:right;">' + numberFormat(t[k]) + '</td>';
			}

			useTable += '<td style="text-align:right;">' + numberFormat(shopTotal) + '</td>';
			useTable += '</tr>';
		}

		useTable += '<tr>';
		useTable += '<td>合計</td>';
		for ( k in totals ) {
			useTable += '<td style="text-align:right;">' + numberFormat(totals[k]) + '</td>';
		}
		useTable += '<td style="text-align:right;">' + numberFormat(grandTotal) + '</td>';
		useTable += '</tr>';
		useTable += '</table>';
		useTable += '</div>';
		// ----------------------------------------------------------


		innerHtml += acquireTable + useTable;
	} else {
		innerHtml += '<p>該当データがありません。</p>';
	}

	$('#result').html(innerHtml);
}
-->
</script>
@endsection

@section('content')
<x-ui.card title="ポイント集計">
<form method="post" name="form1" id="form1" class="form">
<div class="flex flex-wrap items-end gap-3">
<x-ui.field label="集計期間" for="startDate" class="mb-0">
	<div class="flex flex-wrap items-center gap-2">
	<input type="text" name="startDate" value="" id="startDate" class="inputM ui-input w-[9em]" autocomplete="off" /><span>～</span><input type="text" name="endDate" value="" id="endDate" class="inputM ui-input w-[9em]" autocomplete="off" aria-label="終了日" />
	<x-ui.button id="clearBtn" value="クリア">クリア</x-ui.button>
	</div>
	<p class="mt-1 text-[12px] text-muted">例)2012/01/01～2012/02/29</p>
</x-ui.field>
<x-ui.button variant="primary" name="enter" id="enter" value="検索する" icon="search" class="mb-6">検索する</x-ui.button>
</div>
</form>

<div id="result">
</div>
</x-ui.card>
@endsection
