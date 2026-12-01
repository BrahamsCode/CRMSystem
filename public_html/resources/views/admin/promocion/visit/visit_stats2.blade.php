{{--
	来店履歴一覧 — legacy: system/category3/visit/visit_stats2.php
	Variables (VisitStatsService::stats() + controlador): $shops, $isMaster, $periods, $shopCd, $kikan, $udate, $disp,
	$kensu, $page, $selectedDay, $startTime, $endTime, $dispTitle, $titleStr, $data, $total, $widthMultiply,
	$graph, $ages, $jobs, $ratios, $modoruDisp, $modoruKikan, $list, $submitted
	Sin el botón Flash (AdobeAIR) ni el gráfico vertical (el legacy fija $type = "horizontal").
	UI moderna (paso 1): x-ui.card / table / pager. Se conservan form_search, form_change_page (ChangePage, kensuSet,
	ChangeKikan de las barras), #kensu_act, #graph, .graBar y los canvas #total, #nendai_betsu, #shokugyo_betsu (circle.js).
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', '来店履歴一覧 - ' . $siteName)

@section('css')
<style>
/* 来店履歴 (UI moderna): barras de 来店者数 y leyendas de los círculos. Colores = tokens, salvo los de cada serie (los que dibuja circle.js) */
.vs-hl { color: var(--crm-accent-soft-fg); font-size: 1.15em; font-weight: 800; }
.vs-breakdown li { display: flex; align-items: center; gap: 8px; padding: 2px 0; }
.vs-swatch { display: inline-block; width: 12px; height: 12px; flex-shrink: 0; border-radius: 3px; background: var(--c); }
.vs-chart { display: flex; flex-wrap: wrap; align-items: center; gap: 12px 20px; }
.vs-canvas { flex-shrink: 0; } /* circle.js fija este contenedor a 200×200 (position: relative) y pone encima las etiquetas */
.vs-legend { font-size: 12.5px; color: var(--crm-muted); }
.vs-legend li { display: flex; align-items: center; gap: 6px; padding: 1px 0; }
.vs-bars { border-collapse: collapse; width: 100%; }
.vs-bars th { width: 1%; padding: 3px 12px 3px 0; color: var(--crm-muted); font-size: 12.5px; font-weight: 600; text-align: right; white-space: nowrap; }
.vs-bars td { padding: 3px 0; font-variant-numeric: tabular-nums; white-space: nowrap; }
.graLink { text-decoration: none !important; }
.graBar { display: inline-block; max-width: calc(100% - 4em); height: 12px; margin-right: 6px; vertical-align: middle; border-radius: 3px; background: var(--crm-accent); }
.graLink:hover .graBar { background: var(--crm-accent-hover); }
#graph { overflow-x: auto; }
</style>
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac4").accordion('option', 'active', 0);
	window.scroll(0,0);
});
</script>

<script type="text/javascript" src="{{ asset('legacy/system/js/popupwindow-1.8.js') }}"></script>

<script type="text/javascript">
window.onresize = dispScrollbar;
graph_type = 'horizontal';

//表示件数の制御

function kensuSet(parts){
	document.form_change_page.kensu.value = parts.value;
	ChangePage('1');
}

function ChangeKikan(disp, kikan, udate){
	document.form_change_page.disp.value = disp;
	document.form_change_page.kikan.value = kikan;
	document.form_change_page.udate.value = udate;
	ChangePage('1');
}

function ChangePage(page){
	document.form_change_page.page.value = page;
	document.form_change_page.submit();
}

function dispScrollbar() {
	if ($("#graph").width() < 745 && graph_type == 'vertical') {
		$("#graph").css("overflow-x","auto");
	} else {
		$("#graph").css("overflow-x","");
	}
}
</script>

{{-- 円グラフ (始) --}}
<script type="text/javascript" src="{{ asset('legacy/system/js/circle.js') }}"></script>
<script type="text/javascript">
window.onload = function() {
  dispScrollbar();
  var params = {
    caption: false,
    legend: false
  };

  var cg1 = new html5jp.graph.circle("total");
  if( ! cg1 ) { return; }
  var total_items = [
    ["男性", {{ (int) $graph['otoko_total'] }}],
    ["女性", {{ (int) $graph['onna_total'] }}, "#D60000"],
    ["不明", {{ (int) $graph['fumei_total'] }}, "#333333"]
  ];
  cg1.draw(total_items, params);

  var cg2 = new html5jp.graph.circle("nendai_betsu");
  if( ! cg2 ) { return; }
  var nendai_items = [
    ["19歳以下", {{ (int) $ages['customer_0'] }}],
    ["20代", {{ (int) $ages['customer_20'] }}],
    ["30代", {{ (int) $ages['customer_30'] }}],
    ["40代", {{ (int) $ages['customer_40'] }}],
    ["50代", {{ (int) $ages['customer_50'] }}],
    ["60代", {{ (int) $ages['customer_60'] }}],
    ["70歳以上", {{ (int) $ages['customer_70'] }}],
    ["その他", {{ (int) $ages['customer_undef'] }}, "#CCCCCC"]
  ];
  cg2.draw(nendai_items, params);

  var cg3 = new html5jp.graph.circle("shokugyo_betsu");
  if( ! cg3 ) { return; }
  var shokugyo_items = {!! json_encode(array_map(fn ($j) => array_values(array_filter($j, fn ($v) => $v !== null)), $jobs), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!};
  cg3.draw(shokugyo_items, params);
};
</script>
{{-- 円グラフ (終) --}}
@endsection

@section('content')
@php
	$self = route('admin.promocion.visit.stats');
	$legend = function (array $items): string {
		$html = '<ul class="vs-legend">';
		foreach ($items as $label => $color) {
			$html .= '<li><span class="vs-swatch" style="--c:'.e($color).'"></span>'.e($label).'</li>';
		}

		return $html.'</ul>';
	};
	// La misma URL que enviaba ChangePage() (form_change_page, GET)
	$pageUrl = fn ($p) => $self.'?'.http_build_query(['shop_cd' => $shopCd, 'kikan' => $kikan, 'udate' => $udate, 'type' => 'horizontal', 'disp' => $disp, 'kensu' => $kensu, 'page' => $p]).'#result';
@endphp

<x-ui.card title="来店履歴抽出">
<form method="post" name="form_search" id="form_search" class="flex flex-wrap items-end gap-3" action="{{ $self }}">
@if ($isMaster)
<x-ui.field label="店舗" for="vs_shop_cd" :class="'mb-0 min-w-[200px] flex-1' . ($shops->count() < 2 ? ' displayNone' : '')">
<select name="shop_cd" id="vs_shop_cd" class="ui-select">
@foreach ($shops as $shop)
<option value="{{ $shop->cd }}"@selected((int) $shop->cd === $shopCd)>{{ $shop->kaishamei }}</option>
@endforeach
</select>
</x-ui.field>
@else
<x-ui.field label="店舗" class="mb-0 min-w-[200px] flex-1"><p class="py-2 font-semibold">{{ $shops->first()->kaishamei }}</p></x-ui.field>
<input type="hidden" name="shop_cd" value="{{ $shops->first()->cd }}">
@endif
<x-ui.field label="期間" for="vs_kikan" class="mb-0 min-w-[140px]">
<select name="kikan" id="vs_kikan" class="ui-select">
@foreach ($periods as $i => $label)
<option value="{{ $i }}"@selected($kikan === $i)>{{ $label }}</option>
@endforeach
</select>
</x-ui.field>
<x-ui.button variant="primary" type="submit" name="sbm" value="表示" icon="search">表示</x-ui.button>
</form>
</x-ui.card>

@if ($total > 0)

<x-ui.card title="解析">
<div class="grid gap-6 lg:grid-cols-2">
	<div>
		<p class="mb-3 text-[15px]"><strong class="vs-hl">{{ $dispTitle }}</strong>来店人数は<strong class="vs-hl">{{ $total }}人</strong>。</p>
		<p class="mb-1 font-semibold text-muted">【内訳】</p>
		<ul class="vs-breakdown mb-4">
			<li><span class="vs-swatch" style="--c:#1829CE"></span>男性： <strong>{{ $graph['otoko_total'] }}人</strong>来店(<strong>{{ $ratios['otoko'] }}%</strong>)</li>
			<li><span class="vs-swatch" style="--c:#D60000"></span>女性： <strong>{{ $graph['onna_total'] }}人</strong>来店(<strong>{{ $ratios['onna'] }}%</strong>)</li>
			<li><span class="vs-swatch" style="--c:#333333"></span>不明： <strong>{{ $graph['fumei_total'] }}人</strong>来店(<strong>{{ $ratios['fumei'] }}%</strong>)</li>
		</ul>
@if ($isMaster)
		<form method="post" action="{{ route('admin.promocion.visit.csv') }}">
			<input name="start_time" type="hidden" value="{{ $startTime }}" />
			<input name="end_time" type="hidden" value="{{ $endTime }}" />
			<input name="selected_day" type="hidden" value="{{ $selectedDay }}" />
			<input name="kikan" type="hidden" value="{{ $kikan }}" />
			<input name="shop_cd" type="hidden" value="{{ $shopCd }}" />
			<x-ui.button type="submit" name="enter" value="CSV出力する" icon="download">CSV出力する</x-ui.button>
		</form>
@endif
	</div>
	<figure>
		<figcaption class="graphTitleS mb-2 font-bold">性別</figcaption>
		<div class="vs-chart"><div class="vs-canvas"><canvas width="200" height="200" id="total"></canvas></div>{!! $legend(['男性' => '#1829CE', '女性' => '#D60000', '不明' => '#333333']) !!}</div>
	</figure>
	<figure>
		<figcaption class="graphTitleS mb-2 font-bold">年代別</figcaption>
		<div class="vs-chart"><div class="vs-canvas"><canvas width="200" height="200" id="nendai_betsu"></canvas></div>{!! $legend(['19歳以下' => '#1829CE', '20代' => '#C60094', '30代' => '#D60000', '40代' => '#FF9C00', '50代' => '#219C00', '60代' => '#840000', '70歳以上' => '#5FA8FF', 'その他' => '#CCCCCC']) !!}</div>
	</figure>
	<figure>
		<figcaption class="graphTitleS mb-2 font-bold">職業別</figcaption>
		<div class="vs-chart"><div class="vs-canvas"><canvas width="200" height="200" id="shokugyo_betsu"></canvas></div>{!! $legend(\App\Services\Promotions\VisitStatsService::JOB_COLORS) !!}</div>
	</figure>
</div>
</x-ui.card>

<x-ui.card title="来店者数">
<p class="mb-3 font-bold text-accent-fg">{!! $titleStr !!}</p>
<div id="graph">
<table class="vs-bars">
@foreach ($data as $row)
	<tr>
		<th scope="row">{{ $row['title'] }}</th>
		<td>@if ($row['count'] > 0)<a class="graLink" href="javascript:;" onclick="{{ $row['onclick'] }}"><span class="graBar" style="width: {{ $row['count'] * $widthMultiply }}px;"></span></a>@endif{{ $row['count'] }}</td>
	</tr>
@endforeach
</table>
</div>
@if ($modoruDisp !== '')
<div class="mt-4"><x-ui.button size="sm" icon="chevron-left" href="{{ $self }}?shop_cd={{ rawurlencode((string) $shopCd) }}&amp;kikan={{ $modoruKikan }}&amp;udate={{ $selectedDay }}&amp;type=horizontal">{{ $modoruDisp }}</x-ui.button></div>
@endif
</x-ui.card>

<form name="form_change_page" action="{{ $self }}#result" method="get">
<input type="hidden" name="shop_cd" value="{{ $shopCd }}">
<input type="hidden" name="kikan" value="{{ $kikan }}">
<input type="hidden" name="udate" value="{{ $udate }}">
<input type="hidden" name="type" value="horizontal">
<input type="hidden" name="disp" value="{{ $disp }}">
<input type="hidden" name="kensu" value="{{ $kensu }}">
<input type="hidden" name="page" value="{{ $page }}">
</form>

@if ($list !== null)
<x-ui.card id="result" :title="'来客一覧 (' . $list['dispDate'] . ')'" :description="($list['from'] + 1) . '件～' . $list['last'] . '件目/' . $list['count'] . '件中'" flush>
<x-slot:actions>
<label for="kensu_act" class="text-[13px] text-muted">表示件数</label>
<select name="kensu_act" id="kensu_act" class="ui-select w-auto" onchange="kensuSet(this)">
@for ($i = 1; $i <= 5; $i++)
<option value="{{ $i * 10 }}" @selected($kensu === $i * 10)>{{ $i * 10 }}</option>
@endfor
</select>
</x-slot:actions>
<x-ui.table>
<x-slot:head><tr><th scope="col">顧客ID</th><th scope="col">管理番号</th><th scope="col">氏名</th><th scope="col">最新来店</th><th scope="col" class="is-num">来店回数</th><th scope="col"><span class="sr-only">詳細</span></th></tr></x-slot:head>
@foreach ($list['rows'] as $row)
<tr>
	<td>{{ $row->user_id }}</td>
	<td>{{ $row->kanri_id }}</td>
	<td class="font-semibold whitespace-nowrap">{{ $row->name }}</td>
	<td class="whitespace-nowrap">{{ \App\Services\Promotions\VisitStatsService::date((int) $row->last_raiten)->format('Y/m/d H:i:s') }}</td>
	<td class="is-num">{{ $row->count }}</td>
	<td class="text-right"><x-ui.button size="sm" value="詳細" onclick="javascript:window.open('/system/category1/inc/customer_detail.php?kaiin_cd={{ (int) $row->user_cd }}&wintype=no_headers', 'mywindow1', 'width=970, height=550, menubar=no, toolbar=no, scrollbars=yes');">詳細</x-ui.button></td>
</tr>
@endforeach
</x-ui.table>
<x-slot:footer><x-ui.pager :page="$page" :last="$list['maxPage']" :url="$pageUrl" class="m-0" /></x-slot:footer>
</x-ui.card>
@endif

@elseif ($submitted)
<x-ui.card><x-ui.empty icon="inbox" title="現在データはありません。" /></x-ui.card>
@endif
@endsection
