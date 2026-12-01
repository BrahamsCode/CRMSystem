{{--
	配信 (registro hecho) común de los envíos — legacy: system/category3/inc/mail_send_frm.php
	Variables: las comunes de MailController y $mail (MailmagMaster registrado), $in (campos enviados), $imageUrl, $shopNames
	UI moderna (paso 1): x-ui.card/alert; recuentos por operador en una rejilla (antes tabla de maquetación).
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@php
	$v = fn (string $k) => $in[$k] ?? '';
	$m = fn (string $k) => $mail->getAttribute($k);
	$immediate = $v('send_flg') === '1';
	$recurring = in_array($mailType, ['follow', 'auto', 'followdeco', 'autodeco'], true);
	$sendDate = match (true) {
		in_array($mailType, ['follow', 'followdeco'], true) => '毎日' . e($in['step2_jikan'] ?? $v('jikan')) . '時' . e($in['step2_fun'] ?? $v('fun')) . '分',
		in_array($mailType, ['auto', 'autodeco'], true) => '&emsp;' . e($v('display_parameters')),
		in_array($mailType, ['yoyaku', 'posyoyaku', 'remdeco', 'posremdeco'], true) => e($v('search_display')),
		default => e($v('nen') . '年' . $v('tuki') . '月' . $v('hi') . '日' . $v('jikan') . '時' . $v('fun') . '分'),
	};
	$shopNames = $shopNames ?? [];
@endphp

@section('title', $toolName . '配信' . ' - ' . $siteName)

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$("{{ $activeAc }}").accordion('option', 'active', 0);
});
</script>
@endsection

@section('css')
<style>
/* 配信 (UI moderna) */
#ms-table { width: 100%; table-layout: fixed; }
#ms-table th { width: 190px; }
#ms-table td { overflow-wrap: anywhere; }
.ms-body { max-width: 520px; max-height: 420px; padding: 10px 12px; overflow-y: auto; border: 1px solid var(--crm-line); border-radius: var(--crm-radius-ctl); background: var(--crm-surface-2); font-size: 13px; line-height: 1.6; }
.mailKakuninNaiyou2 p { margin: 0 !important; line-height: 1.1; }
.ms-counts { display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 8px; max-width: 640px; margin: 8px 0; }
.ms-counts div { padding: 8px 12px; border: 1px solid var(--crm-line); border-radius: var(--crm-radius-ctl); background: var(--crm-surface-2); }
.ms-counts dt { color: var(--crm-muted); font-size: 12px; font-weight: 700; }
.ms-counts dd { margin: 0; font-size: 18px; font-weight: 800; font-variant-numeric: tabular-nums; }
.ms-image img { float: left; max-width: 240px; margin: 0 14px 8px 0; border-radius: var(--crm-radius-ctl); }
</style>
@endsection

@section('content')
<div id="dummy"></div>

<x-ui.card :title="$toolName . '配信'">

<x-ui.alert variant="success" class="mb-4">@if ($immediate)以下の内容で配信いたしました。@else以下の内容で予約いたしました。@endif</x-ui.alert>

<table class="tableBox" id="ms-table">
  <tr>
    <th>{{ $toolName }}タイトル</th>
    <td>{{ $m('タイトル') }}</td>
  </tr>
  <tr>
    <th>{{ $toolName }}内容<em>※</em></th>
    <td><div class="merumagaKakuninField"><div class="mailKakuninNaiyou{{ str_contains($mailType, 'deco') ? '2' : '' }} ms-body">@if (str_contains($mailType, 'deco')){!! nl2br($m('pc内容')) !!}@else{!! nl2br(e($m('pc内容'))) !!}@endif</div></div></td>
  </tr>

@if (in_array($mailType, ['mail', 'follow', 'auto'], true))
  <tr>
    <th>画像</th>
    <td class="ms-image">
@if ((string) $m('画像有無') === '1' && $imageUrl)
<img src="{{ $imageUrl }}" alt="">
画像タイプ：<b>{{ $m('画像タイプ') }}</b><br>
画像サイズ：横<b>{{ $v('p_size_w') }}</b>px、縦<b>{{ $v('p_size_h') }}</b>px<br>
画像ファイルサイズ：<b>{{ $m('画像サイズ小') }}</b>byte
@endif
	</td>
  </tr>
@endif

  <tr>
    <th>振分条件</th>
    <td>{{ $m('search_display') }}</td>
  </tr>
  <tr>
    <th>{{ $immediate ? '各配信数' : '配信予定数' }}</th>
    <td>
@unless ($immediate)
	<p class="text-[13px] text-muted">
	@if ($recurring)
	以下の数は、現状でのリアルタイム該当顧客数です。<br />実際の配信数を表すものではありませんのでご注意ください。
	@else
	予約のため各配信数は予定の数です。配信までに微増微減する場合があります。
	@endif
	</p>
@endunless
	<dl class="ms-counts">
		<div><dt>パソコン</dt><dd>{{ $m('pc配信数') }}</dd></div>
		<div><dt>DoCoMo</dt><dd>{{ $m('docomo配信数') }}</dd></div>
		<div><dt>AU</dt><dd>{{ $m('au配信数') }}</dd></div>
		<div><dt>Softbank</dt><dd>{{ $m('vodafone配信数') }}</dd></div>
		<div><dt>その他</dt><dd>{{ $m('その他配信数') }}</dd></div>
	</dl>
	<p class="font-bold">総数：{{ $m('配信総数') }}</p>
@if ($immediate)
	<p class="mt-1 text-[13px] text-muted">ここでの総配信数は検索条件にマッチした配信数であり、実際に配信を試みた総数は、メールでの送信レポートをご確認ください。</p>
@endif
	</td>
  </tr>

@if ($v('get_coupon_text') !== '')
  <tr>
    <th>添付クーポン</th>
    <td>{{ $v('get_coupon_text') }}</td>
  </tr>
@endif

@if (! str_contains($mailType, 'yoyaku') && ! str_contains($mailType, 'remdeco'))
  <tr>
    <th>例外顧客</th>
    <td>
@foreach (app(\App\Services\Promotions\MailAudience::class)->customers(\App\Services\Promotions\MailAudience::cds($v('reigai_kaiin_cds'))) as $customer)
【{{ $customer->id }}】　{{ $customer->name }}　({{ $customer->email1 }})<br />
@endforeach
    </td>
  </tr>
@endif

  <tr>
    <th>フッター表記店舗</th>
    <td>{{ $shopNames[$m('登録者')] ?? '' }}</td>
  </tr>
  <tr>
    <th>備考</th>
    <td>{{ $m('備考') }}</td>
  </tr>
  <tr>
    <th>配信日時</th>
@if ($immediate)
    <td>即時配信</td>
@else
    <td >{!! $sendDate !!}</td>
@endif
  </tr>
</table>

</x-ui.card>
@endsection
