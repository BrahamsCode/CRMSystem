{{-- Legacy: system/category1/shukei/point2.php (+ point2_search.php): 【ポイント】集計 por tienda y periodo, ventana sin menú.
     Variables: $in (parámetros GET), $shops (cd => kaishamei), $isMaster, $staffShopCd, $staffShopName, $selfUrl,
       $minYear (int: primer año de tb_point_log), $kikanSent (bool: vino kikan_type),
       $result (CustomerReportService::point2: rirekiTitle, rirekiType, th, unit, min, max,
         shops [nombre => [periods [periodo 2 cifras o año => members, visits, given [合計, 最大, 最小], used [...]], total [...]]]).
     El legacy imprimía el aviso de error de mes/año, que nunca salía (siempre pone el actual): se omite. --}}
@use('App\Services\Customers\LegacyPlain')
@extends('layouts.legacy-popup')

@section('title', 'トップ -総合業務管理システム-')

@section('css')
@include('admin.clientes.reports.partials.head')
<link rel="stylesheet" type="text/css" href="/system/plugin/ui-datepicker/ui.datepicker.css" />
@endsection

@section('js')
<script type="text/javascript" src="/system/plugin/ui-datepicker/ui.datepicker-ja.js"></script>
<script type="text/javascript" src="/system/plugin/ui-datepicker/gcalendar-holidays.js"></script>
<script type="text/javascript">
$(document).ready(function() {

	// 日別・月別・年度別の入力切替 ============================================================

	$("input[name='kikan_type']").change(kikanTypeChange);

	function kikanTypeChange() {

		var val = $("input[name='kikan_type']:checked").val();

		$("#kikan_type_input1,#kikan_type_input2,#kikan_type_input3").hide();
		$("#kikan_type_input"+val).show();

	}

	kikanTypeChange();

});
</script>
@endsection

@php
	$kikan = (string) ($in['kikan_type'] ?? '');
	$sel = fn (string $name, int $value) => (string) ($in[$name] ?? '') !== '' && (int) $in[$name] === $value ? ' selected' : '';
	$years = range((int) now('Asia/Tokyo')->format('Y'), $minYear);
	$gray = fn (string $v) => '<span class="text-muted">' . $v . '</span>';
@endphp

@section('content')
<div class="space-y-4">

<h1 class="font-heading text-lg font-semibold text-ink">【ポイント】集計</h1>

<form method="get" name="form_search" id="form_search" action="{{ $selfUrl }}" class="rounded-card border border-line bg-surface p-4 [&_div]:m-0">
	<div class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">

	<div class="min-w-0">
		<div class="mb-1 block text-xs font-medium text-muted">集計店舗</div>
		@if ($isMaster)
		<select name="touroku_shop_cd" class="max-w-full{{ count($shops) < 2 ? ' displayNone' : '' }}">
		<option value="">▼店舗選択</option>
		@foreach ($shops as $cd => $name)
		<option value="{{ $cd }}"{{ $sel('touroku_shop_cd', (int) $cd) }}>{{ $name }}</option>
		@endforeach
		</select>
		@else
		{{ LegacyPlain::text($staffShopName) }}
		<input type="hidden" name="touroku_shop_cd" value="{{ $staffShopCd }}">
		@endif
	</div>

	<div class="min-w-0">
		<div class="mb-1 block text-xs font-medium text-muted">集計期間</div>
		<div class="flex flex-wrap gap-x-4 gap-y-1 text-sm">
		<label for="kikan_type1" class="inline-flex items-center gap-1"><input type="radio" name="kikan_type" id="kikan_type1" value="1"@if ($kikan === '' || $kikan === '1') checked="checked"@endif />日別</label>
		<label for="kikan_type2" class="inline-flex items-center gap-1"><input type="radio" name="kikan_type" id="kikan_type2" value="2"@if ($kikan === '2') checked="checked"@endif />月別</label>
		<label for="kikan_type3" class="inline-flex items-center gap-1"><input type="radio" name="kikan_type" id="kikan_type3" value="3"@if ($kikan === '3') checked="checked"@endif />年度別</label>
		</div>

		<div id="kikan_type_input1" class="mt-2 text-sm" style="display:none;">
		<p class="mb-1 text-muted">指定月のポイント集計を日別に表示します。</p>
		<select name="type_m_year"><option value="">&nbsp;</option>@foreach ($years as $y)<option value="{{ $y }}"{{ $sel('type_m_year', $y) }}>{{ $y }}</option>@endforeach</select>年
		<select name="type_m_month"><option value="">&nbsp;</option>@for ($i = 1; $i <= 12; $i++)<option value="{{ sprintf('%02d', $i) }}"{{ $sel('type_m_month', $i) }}>{{ sprintf('%02d', $i) }}</option>@endfor</select>月
		</div>

		<div id="kikan_type_input2" class="mt-2 text-sm" style="display:none;">
		<p class="mb-1 text-muted">指定年度のポイント集計を月別に表示します。</p>
		<select name="type_y_year"><option value="">&nbsp;</option>@foreach ($years as $y)<option value="{{ $y }}"{{ $sel('type_y_year', $y) }}>{{ $y }}</option>@endforeach</select>年
		</div>

		<div id="kikan_type_input3" class="mt-2 text-sm" style="display:none;">
		<p class="text-muted">年度別のポイント集計を表示します。</p>
		</div>
	</div>
	</div>

	<div class="mt-4 flex justify-center">
		<x-ui.button variant="primary" type="submit" value="表示" icon="search">表示</x-ui.button>
	</div>
</form>

<h2 class="font-heading text-base font-semibold text-ink">【ポイント】&nbsp;{{ $result['rirekiTitle'] }}の集計結果&emsp;{{ $result['rirekiType'] }}</h2>
@if (count($result['shops']) > 0)
@foreach ($result['shops'] as $shopName => $shop)
<x-ui.card :title="(string) $shopName" flush>
	<div class="ui-table-wrap">
	<table class="ui-table">
	<thead>
	<tr>
	<th rowspan="2" scope="col">{{ $result['th'] }}</th>
	<th rowspan="2" scope="col" class="is-num">顧客数</th>
	<th rowspan="2" scope="col" class="is-num">顧客延べ数</th>
	<th colspan="3" scope="colgroup" class="text-center">ポイント付与数</th>
	<th colspan="3" scope="colgroup" class="text-center">ポイント還元数</th>
	</tr>
	<tr>
	<th scope="col" class="is-num">合計</th>
	<th scope="col" class="is-num">最大</th>
	<th scope="col" class="is-num">最小</th>
	<th scope="col" class="is-num">合計</th>
	<th scope="col" class="is-num">最大</th>
	<th scope="col" class="is-num">最小</th>
	</tr>
	</thead>
	<tbody>
@for ($i = $result['min']; $i <= $result['max']; $i++)
@php $p = $shop['periods'][sprintf('%02d', $i)] ?? null; @endphp
	<tr>
	<th>{{ $i }}{{ $result['unit'] }}</th>
@if ($p === null)
	<td class="is-num tnum">{!! $gray('0人') !!}</td>
	<td class="is-num tnum">{!! $gray('0人') !!}</td>
	<td class="is-num tnum bg-accent-soft">{!! $gray('0') !!}</td>
	<td class="is-num tnum">{!! $gray('0') !!}</td>
	<td class="is-num tnum">{!! $gray('0') !!}</td>
	<td class="is-num tnum bg-accent-soft">{!! $gray('0') !!}</td>
	<td class="is-num tnum">{!! $gray('0') !!}</td>
	<td class="is-num tnum">{!! $gray('0') !!}</td>
@else
	<td class="is-num tnum">{{ number_format($p['members']) }}人</td>
	<td class="is-num tnum">{{ number_format($p['visits']) }}人</td>
	<td class="is-num tnum bg-accent-soft">{{ number_format($p['given'][0]) }}</td>
	<td class="is-num tnum">{{ number_format($p['given'][1]) }}</td>
	<td class="is-num tnum">{{ number_format($p['given'][2]) }}</td>
	<td class="is-num tnum bg-accent-soft">{{ number_format($p['used'][0]) }}</td>
	<td class="is-num tnum">{{ number_format($p['used'][1]) }}</td>
	<td class="is-num tnum">{{ number_format($p['used'][2]) }}</td>
@endif
	</tr>
@endfor
	</tbody>
	<tfoot>
	<tr class="border-t-2 border-line font-semibold">
	<th>&nbsp;</th>
@foreach ($shop['total'] as $totalKey => $value)
	<td class="is-num tnum{{ in_array($totalKey, ['付与合計', '還元合計'], true) ? ' bg-accent-soft' : '' }}">{{ number_format($value) }}{{ in_array($totalKey, ['顧客数', '顧客延べ数'], true) ? '人' : '' }}</td>
@endforeach
	</tr>
	</tfoot>
	</table>
	</div>
</x-ui.card>
@endforeach
@else
<x-ui.empty icon="inbox" :title="$kikanSent ? '該当データがありません。' : '集計の方法と期間を指定してください。'" />
@endif

</div>
@endsection
