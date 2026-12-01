{{--
	過去配信詳細 + クリックカウンタ — legacy: system/category3/inc/mailmag_shousai2.php (+ graph_sql.php)
	Variables: $mailType, $toolName, $pageTitle, $mail, $stats (ClickStats::forMail), $imageUrl, $imagePath, $couponTitle,
	  $shopNames, $isMaster, $canCreate, $backQuery, $routes
	UI moderna (paso 1): x-ui.card; los canvas de circle.js (#total, #nendai_betsu, #shokugyo_betsu) van cada uno en su contenedor (circle.js lo fija a 200×200).
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', $pageTitle . '詳細' . ' - ' . $siteName)

@php
	$m = fn (string $c) => $mail->getAttribute($c);
	$a = $stats['ages'];
	$jobs = collect($stats['jobs'])->map(fn ($n, $job) => [$job, $n, \App\Services\Promotions\ClickStats::JOB_COLORS[$job] ?? null])->values()->all();
	$size = $imagePath && is_file($imagePath) ? getimagesize($imagePath) : null;
@endphp

@section('css')
<style>
#msh-table { width: 100%; table-layout: fixed; }
#msh-table th { width: 190px; }
#msh-table td { overflow-wrap: anywhere; }
.msh-body { max-width: 520px; max-height: 420px; padding: 10px 12px; overflow-y: auto; border: 1px solid var(--crm-line); border-radius: var(--crm-radius-ctl); background: var(--crm-surface-2); font-size: 13px; line-height: 1.6; }
.mailKakuninNaiyou2 p { margin: 0 !important; line-height: 1.1; }
.msh-image img { float: left; max-width: 240px; margin: 0 14px 8px 0; border-radius: var(--crm-radius-ctl); }
.msh-chart { display: flex; flex-direction: column; align-items: center; gap: 10px; padding: 14px; border: 1px solid var(--crm-line); border-radius: var(--crm-radius-ctl); background: var(--crm-surface-2); }
.msh-chart figcaption { color: var(--crm-accent-soft-fg); font-size: 15px; font-weight: 800; }
.msh-canvas { flex-shrink: 0; }
.msh-empty { display: flex; align-items: center; height: 200px; color: var(--crm-danger); font-weight: 700; }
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
    ["19歳以下", {{ $a['customer_0'] }}],
    ["20代", {{ $a['customer_20'] }}],
    ["30代", {{ $a['customer_30'] }}],
    ["40代", {{ $a['customer_40'] }}],
    ["50代", {{ $a['customer_50'] }}],
    ["60代", {{ $a['customer_60'] }}],
    ["70歳以上", {{ $a['customer_70'] }}],
    ["その他", {{ $a['customer_undef'] }}, "#CCCCCC"]
  ];
  cg2.draw(nendai_items, params);

  var cg3 = new html5jp.graph.circle("shokugyo_betsu");
  if( ! cg3 ) { return; }
  var shokugyo_items = {!! json_encode($jobs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!};
  cg3.draw(shokugyo_items, params);
};

$(document).ready(function() {
	$("{{ \App\Http\Controllers\Admin\Promotions\MailController::activeAc($mailType) }}").accordion('option', 'active', 0);
});
</script>
@endsection

@section('content')
<x-ui.card :title="$pageTitle">
<table class="tableBox" id="msh-table">
  <tr>
    <th>{{ $toolName }}タイトル</th>
    <td class="font-semibold">{{ $m('タイトル') }}</td>
  </tr>
  <tr>
    <th>{{ $toolName }}内容<em class="attention">※</em></th>
    <td><div class="merumagaKakuninField"><div class="mailKakuninNaiyou{{ $mail->type_flg === 'deco' ? '2' : '' }} msh-body">@if ($mail->type_flg === 'deco'){!! nl2br($m('pc内容')) !!}@else{!! nl2br(e($m('pc内容'))) !!}@endif</div></div></td>
  </tr>
@if ((string) $m('画像有無') === '1' && $imageUrl)
<tr>
    <th>画像</th>
    <td class="msh-image">
<img src="{{ $imageUrl }}" alt="">
画像タイプ：<b>{{ $m('画像タイプ') }}</b><br>
画像サイズ：横<b>{{ $size[0] ?? '' }}</b>px、縦<b>{{ $size[1] ?? '' }}</b>px<br>
画像ファイルサイズ：<b>{{ $m('画像サイズ小') }}</b>byte
    </td>
</tr>
@endif
  <tr>
    <th>振分条件</th>
    <td>{{ $m('search_display') }}</td>
  </tr>
@if ($mail->type_data_cd)
  <tr>
    <th>添付クーポン</th>
    <td>
		{{ $couponTitle }}
    </td>
  </tr>
  <tr>
    <th>メルマガ投稿店舗</th>
    <td>{{ $shopNames[$m('店id')] ?? '' }}</td>
  </tr>
@endif
  <tr>
    <th>フッター表記店舗</th>
    <td>{{ $shopNames[$m('登録者')] ?? '' }}</td>
  </tr>
  <tr>
    <th>メルマガ投稿店舗</th>
    <td>{{ $shopNames[$m('店id')] ?? '' }}</td>
  </tr>
  <tr>
    <th>備考</th>
    <td>{!! nl2br(e($m('備考'))) !!}</td>
  </tr>
  <tr>
    <th>配信時間</th>
    <td>
    {{ $m('配信日時') }}
    </td>
  </tr>
</table>
</x-ui.card>

<!-- アクセス解析 -->
<x-ui.card title="クリックカウンタ">
@if ($stats['count'] > 0 && $isMaster)
<x-slot:actions>
	<form method="post" action="{{ $routes['clicksCsv'] }}">
		@csrf
		<input name="mailmagcd" type="hidden" value="{{ $mail->cd }}" />
		<x-ui.button size="sm" type="submit" name="enter" value="CSV出力する" icon="download">CSV出力する</x-ui.button>
	</form>
</x-slot:actions>
@endif
<div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
	<figure class="msh-chart">
		<figcaption>性別</figcaption>
		@if ($stats['count'] > 0)
		<div class="msh-canvas"><canvas width="200" height="200" id="total"></canvas></div>
		@else
		<p class="msh-empty">データはありません</p>
		@endif
	</figure>
	<figure class="msh-chart">
		<figcaption>年代別</figcaption>
		@if ($stats['count'] > 0)
		<div class="msh-canvas"><canvas width="200" height="200" id="nendai_betsu"></canvas></div>
		@else
		<p class="msh-empty">データはありません</p>
		@endif
	</figure>
	<figure class="msh-chart">
		<figcaption>職業別</figcaption>
		@if ($jobs !== [])
		<div class="msh-canvas"><canvas width="200" height="200" id="shokugyo_betsu"></canvas></div>
		@else
		<p class="msh-empty">データはありません</p>
		@endif
	</figure>
</div>
<x-slot:footer>
<x-ui.button :href="$routes['past'] . '?' . http_build_query($backQuery)" icon="chevron-left" class="mr-auto">一覧へ戻る</x-ui.button>
@if (in_array($mailType, ['mail', 'deco'], true) && $canCreate)
<form action="{{ $routes['select'] }}" method="post">
@csrf
<input type="hidden" name="mailmagcd" value="{{ $mail->cd }}">
<x-ui.button variant="primary" type="submit" name="act" :value="'同じ内容で新規に' . $toolName . '配信する'" icon="mail">同じ内容で新規に{{ $toolName }}配信する</x-ui.button>
</form>
@endif
</x-slot:footer>
</x-ui.card>
@endsection
