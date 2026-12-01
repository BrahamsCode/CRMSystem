{{--
	過去プッシュ配信詳細 — legacy: system/category3/push/push_past_shousai.php → category3/inc/push_shousai.php
	Variables: $push (fila con title, body (HTML ya escapado), shop_cd, post_type, post_point, point_expiration_date,
	  search_display, touroku_date, image), $dataType (push|mailmaga), $pushCd, $shopName, $query (query string),
	  PushReport::detail(): $unread, $time, $sexCounts, $sexRows, $jobs, $jobCounts, $jobRows, $ages; $activeAc
	UI moderna (paso 1): x-ui.card/table; los gráficos de Chart.js (#pieArea_*, #pieLegend_*) en una rejilla responsive con tokens.
--}}
@php
	$report = \App\Services\Promotions\PushReport::class;
	$zone = \App\Services\Promotions\LegacyTime::ZONE;

	$pageTitle = '過去プッシュ配信詳細';
	$timeCounts = array_map('count', $time);
	$ageCounts = array_map('count', $ages);
	$calcResultFlg = count($unread) > 0 || array_sum($timeCounts) > 0;
	$ageResultFlg = array_sum($ageCounts) > 0;
	$keep = array_intersect_key($query, array_flip(['page', 'kensu', 'data_type']));
	$detailUrl = route('admin.promocion.push.show') . '?' . http_build_query(['pushcd' => $pushCd] + $keep);

	// Lista de la porción elegida del gráfico (calc_index vacío = 未読)
	$detailRows = [];
	$heading = null;
	if (array_key_exists('calc_index', $query)) {
		$key = (string) $query['calc_index'];
		$detailRows = $key === '' ? $unread : ($time[$key] ?? []);
		$heading = '時間別集計 - ' . ($report::TIME_BUCKETS[$key][0] ?? '未読');
	} elseif (array_key_exists('sex_index', $query)) {
		$detailRows = $sexRows[(string) $query['sex_index']] ?? [];
		$heading = '性別集計 - ' . ($report::SEXES[(string) $query['sex_index']] ?? '');
	} elseif (array_key_exists('job_index', $query)) {
		$detailRows = $jobRows[(string) $query['job_index']] ?? [];
		$heading = '職業集計 - ' . $query['job_index'];
	} elseif (array_key_exists('age_index', $query)) {
		$detailRows = $ages[(string) $query['age_index']] ?? [];
		$heading = '年代集計 - ' . ($report::AGES[(string) $query['age_index']] ?? '');
	}

	$dataset = function (array $labels, array $counts, callable $color) {
		$out = [];
		foreach ($labels as $key => $label) {
			[$c, $h] = $color($key);
			$out[] = ['value' => (int) ($counts[$key] ?? 0), 'color' => $c, 'lineColor' => $c, 'highlight' => $h, 'label' => (string) $label, 'index' => (string) $key];
		}
		return $out;
	};
	$calcData = $dataset(array_map(fn ($b) => $b[0], $report::TIME_BUCKETS), $timeCounts, fn ($k) => $report::TIME_COLORS[$k]);
	$calcData[] = ['value' => count($unread), 'color' => '#FF6666', 'lineColor' => '#FF6666', 'highlight' => '#FF9966', 'label' => '未読', 'index' => ''];
	$sexData = $dataset($report::SEXES, $sexCounts, fn ($k) => $report::SEX_COLORS[$k]);
	$jobData = $dataset($jobs === [] ? [] : array_combine($jobs, $jobs), $jobCounts,
		fn ($k) => $report::JOB_COLORS[array_search((string) $k, $jobs, true) % count($report::JOB_COLORS)]);
	$ageData = $dataset($report::AGES, $ageCounts, fn ($k) => $report::AGE_COLORS[$k]);
	$backUrl = ($dataType === 'push' ? route('admin.promocion.push.past') : route('admin.promocion.mail.past')) . '?' . http_build_query($query);
	$isPoint = (int) ($push['post_type'] ?? 0) === 2;
	$json = fn ($v) => json_encode($v, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
@endphp
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', $pageTitle . '詳細 - ' . $siteName)

@section('css')
<style>
	#pps-table { width: 100%; table-layout: fixed; }
	#pps-table th { width: 190px; }
	#pps-table td { overflow-wrap: anywhere; }
	.pps-image img { float: left; max-width: 240px; margin: 0 14px 8px 0; border-radius: var(--crm-radius-ctl); }
	.pieGrapArea { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 20px; }
	.pieGrapAreaCell { min-width: 0; padding: 14px; border: 1px solid var(--crm-line); border-radius: var(--crm-radius-ctl); background: var(--crm-surface-2); }
	.pieGrapAreaCell .title { margin-bottom: 10px; padding-bottom: 6px; border-bottom: 1px solid var(--crm-line); color: var(--crm-muted); font-size: 15px; font-weight: 800; }
	.pieGrapAreaCell .title small { margin-left: 10px; font-size: 12px; }
	.graphArea { display: block; max-width: 100%; padding: 12px 0; }
	.graphLegend { padding: 6px 0 0; overflow: hidden; }
	ul.pie-legend { display: flex; flex-wrap: wrap; justify-content: center; gap: 4px 10px; margin: 0; padding: 0; list-style: none; font-size: 12.5px; }
	ul.pie-legend > li { display: flex; align-items: center; }
	ul.pie-legend > li span { display: inline-block; width: 14px; height: 14px; margin-right: 5px; border-radius: 999px; }
</style>
@endsection

@section('js')
<script type="text/javascript" src="/system/js/Chart.min.js"></script>
<script type="text/javascript">
	$(document).ready(function() {
		window.scroll(0, 0);
	});

	var datasets_calc = {!! $json($calcData) !!};
	var datasets_sex = {!! $json($sexData) !!};
	var datasets_job = {!! $json($jobData) !!};
	var datasets_age = {!! $json($ageData) !!};
	var detailUrl = {!! $json($detailUrl) !!};

	// Leyenda con enlaces a la lista de clientes de cada porción (el legacy enlazaba la de ocupación con `jpb_index`)
	function legendTemplate(name, param) {
		return "<ul class=\"<%=name.toLowerCase()%>-legend\"><% for (var i=0; i<" + name + ".length; i++){%><li><a href=\"" + detailUrl + "&" + param + "=<%=encodeURIComponent(" + name + "[i].index)%>\"><span style=\"background-color:<%=" + name + "[i].lineColor%>\">&nbsp;&nbsp;&nbsp;</span><%if(" + name + "[i].label){%><%=" + name + "[i].label%>(<%=" + name + "[i].value%>)<%}%></a></li><%}%></ul>";
	}
	var options_calc = { animateRotate: false, legendTemplate: legendTemplate('datasets_calc', 'calc_index') };
	var options_sex = { animateRotate: false, legendTemplate: legendTemplate('datasets_sex', 'sex_index') };
	var options_job = { animateRotate: false, legendTemplate: legendTemplate('datasets_job', 'job_index') };
	var options_age = { animateRotate: false, legendTemplate: legendTemplate('datasets_age', 'age_index') };

	$(function() {
		var pie = function (id, data, options) {
			if (!document.getElementById("pieArea_" + id)) return;
			var chart = new Chart(document.getElementById("pieArea_" + id).getContext("2d")).Pie(data, options);
			document.getElementById("pieLegend_" + id).innerHTML = chart.generateLegend();
		};
		pie("calc", datasets_calc, options_calc);
		pie("age", datasets_age, options_age);
		pie("sex", datasets_sex, options_sex);
		pie("job", datasets_job, options_job);
	});
</script>
@endsection

@section('content')
<x-ui.card :title="$pageTitle">
	<table class="tableBox" id="pps-table">
		<tr>
			<th>通知タイプ</th>
			<td>{{ $isPoint ? 'ポイントチケット配信' : '通常プッシュ配信' }}</td>
		</tr>
		@if ($isPoint)
		<tr>
			<th>付与ポイント数</th>
			<td>{{ $push['post_point'] }}ポイント</td>
		</tr>
		<tr>
			<th>ポイントの有効期限</th>
			<td>{{ \Illuminate\Support\Carbon::createFromTimestamp((int) $push['point_expiration_date'], $zone)->format('Y-m-d H:i:s') }}まで</td>
		</tr>
		@endif
		<tr>
			<th>プッシュタイトル</th>
			<td class="font-semibold">{{ $push['title'] }}</td>
		</tr>
		<tr>
			<th>プッシュ内容<em class="attention">※</em></th>
			<td>{!! $push['body'] !!}</td>
		</tr>
		@if ($push['image'])
		<tr>
			<th>画像</th>
			<td class="pps-image">
				<img src="{{ $push['image']['url'] }}" alt="">
				画像サイズ：横<b>{{ $push['image']['size'][0] }}</b>px、縦<b>{{ $push['image']['size'][1] }}</b>px<br>
			</td>
		</tr>
		@endif
		<tr>
			<th>振分条件</th>
			<td>{{ $push['search_display'] ?? '' }}</td>
		</tr>
		<tr>
			<th>プッシュ投稿店舗</th>
			<td>{{ $shopName }}</td>
		</tr>
		<tr>
			<th>配信時間</th>
			<td>{{ \Illuminate\Support\Carbon::createFromTimestamp((int) $push['touroku_date'], $zone)->format('Y年m月d日 H:i:s') }}</td>
		</tr>
	</table>
<x-slot:footer><x-ui.button :href="$backUrl" icon="chevron-left" class="mr-auto">一覧へ戻る</x-ui.button></x-slot:footer>
</x-ui.card>

@if ($calcResultFlg || $sexCounts || $jobCounts || $ageResultFlg)
<x-ui.card title="集計グラフ">
	<div class="pieGrapArea">
		@if ($calcResultFlg)
		<div class="pieGrapAreaCell">
			<div class="title">時間別集計</div>
			<canvas id="pieArea_calc" class="graphArea"></canvas>
			<div id="pieLegend_calc" class="graphLegend"></div>
		</div>
		@endif
		@if ($sexCounts)
		<div class="pieGrapAreaCell">
			<div class="title">性別集計</div>
			<canvas id="pieArea_sex" class="graphArea"></canvas>
			<div id="pieLegend_sex" class="graphLegend"></div>
		</div>
		@endif
		@if ($jobCounts || $ageResultFlg)
		<div class="pieGrapAreaCell">
			<div class="title">職業集計</div>
			<canvas id="pieArea_job" class="graphArea"></canvas>
			<div id="pieLegend_job" class="graphLegend"></div>
		</div>
		@if ($ageResultFlg)
		<div class="pieGrapAreaCell">
			<div class="title">年代別集計</div>
			<canvas id="pieArea_age" class="graphArea"></canvas>
			<div id="pieLegend_age" class="graphLegend"></div>
		</div>
		@endif
		@endif
	</div>
</x-ui.card>

	@if ($heading !== null || count($detailRows) > 0)
	<x-ui.card :title="'集計グラフ' . ($heading !== null ? ' - ' . $heading : '')" flush>
		@if (count($detailRows) > 0)
		<x-ui.table>
		<x-slot:head>
			<tr>
				<th scope="col">ID</th>
				<th scope="col">名前</th>
				<th scope="col">電話番号</th>
				<th scope="col">登録店舗</th>
				<th scope="col">会員登録日</th>
				<th scope="col" class="is-num">年齢</th>
				<th scope="col">性別</th>
				<th scope="col">職業</th>
			</tr>
		</x-slot:head>
			@foreach ($detailRows as $r)
			<tr>
				<td>{{ $r->login_id }}</td>
				<td class="font-semibold whitespace-nowrap">{{ $r->name }}</td>
				<td class="whitespace-nowrap">{{ $r->tel }}</td>
				<td>{{ $r->kaishamei }}</td>
				<td class="whitespace-nowrap">{{ $r->touroku_ymd }}</td>
				<td class="is-num">{{ $r->age }}</td>
				<td>{{ $r->kojin_sex }}</td>
				<td>{{ $r->job }}</td>
			</tr>
			@endforeach
		</x-ui.table>
		@endif
	</x-ui.card>
	@endif
@endif
@endsection
