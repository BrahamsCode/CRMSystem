{{--
	クリックカウンタ — legacy: system/category3/inc/mailmag_graph2.php (+ graph_sql.php), común a
	mail_mag/mailmag_analyze, decomail/mailmag_analyze, mycoupon/mycoupon_analyze y anketo/anketo_analyze.
	Variables: $pageTitle, $activeAc, $requestType, $stats (ClickStats), $isMaster
	UI moderna (paso 1): x-ui.card; los tres canvas de circle.js en tarjetas (cada uno en su propio div, circle.js fija el tamaño del padre).
	La descarga CSV por Adobe AIR/Flash del legacy se cambia por el formulario normal.
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', $pageTitle . ' - ' . $siteName)

@php
	$ages = $stats['ages'];
	$jobItems = collect($stats['jobs'])->map(fn ($n, $job) => [$job, $n, \App\Services\Promotions\ClickStats::JOB_COLORS[$job] ?? ''])->values();
@endphp

@section('css')
<style>
.cg-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 320px), 1fr)); gap: 16px; }
.cg-chart { display: flex; flex-direction: column; align-items: center; gap: 10px; margin: 0; padding: 14px; border: 1px solid var(--crm-line); border-radius: var(--crm-radius-ctl); background: var(--crm-surface-2); }
.cg-chart figcaption { color: var(--crm-accent-soft-fg); font-size: 15px; font-weight: 800; }
.cg-canvas { flex-shrink: 0; max-width: 100% !important; overflow: hidden; }
.cg-canvas canvas { max-width: 100%; height: auto; }
</style>
@endsection

@section('js')
<!--[if IE]><script type="text/javascript" src="{{ asset('legacy/system/js/excanvas.js') }}"></script><![endif]-->
<script type="text/javascript" src="{{ asset('legacy/system/js/circle.js') }}"></script>
<script type="text/javascript">
window.onload = function() {
  var params = {
    caption: true,
    legend: false
  };

  var cg1 = new html5jp.graph.circle("total");
  if( ! cg1 ) { return; }
  var total_items = [
    ["男性", {{ $stats['otoko_total'] }}],
    ["女性", {{ $stats['onna_total'] }}, "#D60000"],
    ["不明", {{ $stats['fumei_total'] }}, "#333333"]
  ];
  cg1.draw(total_items, params);

  var cg2 = new html5jp.graph.circle("nendai_betsu");
  if( ! cg2 ) { return; }
  var nendai_items = [
    ["19歳以下", {{ $ages['customer_0'] ?? 0 }}],
    ["20代", {{ $ages['customer_20'] ?? 0 }}],
    ["30代", {{ $ages['customer_30'] ?? 0 }}],
    ["40代", {{ $ages['customer_40'] ?? 0 }}],
    ["50代", {{ $ages['customer_50'] ?? 0 }}],
    ["60代", {{ $ages['customer_60'] ?? 0 }}],
    ["70歳以上", {{ $ages['customer_70'] ?? 0 }}],
    ["その他", {{ $ages['customer_undef'] ?? 0 }}, "#CCCCCC"]
  ];
  cg2.draw(nendai_items, params);

  var cg3 = new html5jp.graph.circle("shokugyo_betsu");
  if( ! cg3 ) { return; }
  var shokugyo_items = {!! json_encode($jobItems, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!};
  cg3.draw(shokugyo_items, params);
};

$(document).ready(function() {
	$("{{ $activeAc }}").accordion('option', 'active', 0);
	window.scroll(0,0);
});
</script>
@endsection

@section('content')
<x-ui.card :title="$pageTitle">
@if ($stats['count'] > 0)
<div id="graph" class="cg-grid">
	<figure class="cg-chart">
		<figcaption class="graphTitleM">性別</figcaption>
		<div class="cg-canvas"><canvas width="300" height="300" id="total"></canvas></div>
	</figure>
	<figure class="cg-chart">
		<figcaption class="graphTitleM">年代別</figcaption>
		<div class="cg-canvas"><canvas width="300" height="300" id="nendai_betsu"></canvas></div>
	</figure>
	<figure class="cg-chart">
		<figcaption class="graphTitleM">職業別</figcaption>
		@if ($jobItems->isNotEmpty())
		<div class="cg-canvas"><canvas width="300" height="300" id="shokugyo_betsu"></canvas></div>
		@else
		<p class="flex h-[300px] items-center text-[18px] font-bold text-danger">データはありません</p>
		@endif
	</figure>
</div>

<p class="mt-4 text-[13px] text-muted">※当集計は、配信されたメルマガに記載されるマイページへのリンクからアクセスされた数をもとに集計しております。</p>
@if ($isMaster)
<x-slot:footer>
	<form method="post" action="{{ route('legacy.promocion.inc.csv_download') }}" class="ml-auto">
		@csrf
		<input name="request_type" type="hidden" value="{{ $requestType }}" />
		<x-ui.button type="submit" name="enter" value="CSV出力する" icon="download">CSV出力する</x-ui.button>
	</form>
</x-slot:footer>
@endif
@else
<x-ui.empty icon="inbox" title="該当する情報がみつかりません。" />
@endif
</x-ui.card>
@endsection
