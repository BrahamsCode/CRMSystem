{{--
	配信確認 común de los envíos — legacy: system/category3/inc/mail_confirm_frm.php

	Variables: las comunes de MailController (mailType, toolName, routes…) y
	  $in (campos ya convertidos), $error, $pastTime, $dispBody (デコメール), $preview, $image (p_* + url),
	  $excludedCustomers, $shopNames, $coupon, $fromMail, $verify
	UI moderna (paso 1): x-ui.card/alert/button; la vista previa del móvil (mobileframe.gif del legacy) es un marco CSS con
	tokens. Se conservan #testMail_btn, #testMailSendForm y sus campos (testMail.js) y los formularios y name de cada botón.
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@php
	$v = fn (string $k) => $in[$k] ?? '';
	$deco = str_contains($mailType, 'deco');
	$cssClass = $deco ? 'mailKakuninNaiyou2' : 'mailKakuninNaiyou';
	$ok = ! $error && ! $pastTime;
	$imageFields = ['p_name_b', 'p_name_s', 'p_kakucyo', 'p_type', 'p_size_b', 'p_size_s', 'p_size_w', 'p_size_h'];
	$hiddenFields = function (array $fields, array $skip = []) {
		$html = '';
		foreach ($fields as $key => $val) {
			if (in_array($key, $skip, true)) {
				continue;
			}
			if (is_array($val)) {
				foreach ($val as $subKey => $subVal) {
					$html .= '<input type="hidden" name="'.e($key).'['.e($subKey).']" value="'.e(is_scalar($subVal) ? $subVal : '').'" />'."\n";
				}
			} else {
				$html .= '<input type="hidden" name="'.e($key).'" value="'.e((string) $val).'" />'."\n";
			}
		}
		return $html;
	};
	$sendDate = match (true) {
		in_array($mailType, ['follow', 'followdeco'], true) => '毎日' . ($in['step2_jikan'] ?? $v('jikan')) . '時' . ($in['step2_fun'] ?? $v('fun')) . '分',
		in_array($mailType, ['auto', 'autodeco'], true) => $v('display_parameters'),
		in_array($mailType, ['yoyaku', 'posyoyaku', 'remdeco', 'posremdeco'], true) => '',
		default => $v('nen') . '年' . $v('tuki') . '月' . $v('hi') . '日' . $v('jikan') . '時' . $v('fun') . '分　配信',
	};
@endphp

@section('title', $toolName . '配信' . ' - ' . $siteName)

@section('css')
<link href="{{ asset('legacy/system/category3/css/colorbox.css') }}" rel="stylesheet" type="text/css" media="all" />
@include('admin.promocion.inc._estilos_envio')
<style>
/* 配信確認 (UI moderna) */
#mc-table { width: 100%; table-layout: fixed; }
#mc-table td { overflow-wrap: anywhere; }
#mc-table th { width: 190px; }
.mc-body { display: flex; flex-wrap: wrap; gap: 20px; align-items: flex-start; }
.mc-raw { flex: 1 1 260px; max-width: 420px; height: 480px; padding: 10px 12px; overflow-y: auto; border: 1px solid var(--crm-line); border-radius: var(--crm-radius-ctl); background: var(--crm-surface-2); font-size: 13px; line-height: 1.6; }
.mc-phone { flex: 0 0 auto; width: 260px; padding: 34px 10px 40px; border: 1px solid var(--crm-line-strong); border-radius: 36px; background: var(--crm-surface-3); box-shadow: var(--crm-shadow-md); }
.mc-phone__screen { height: 420px; overflow-y: auto; padding: 8px; border-radius: 6px; background: var(--crm-surface); font-size: 12.5px; line-height: 1.5; }
.mailKakuninNaiyou2 p { margin: 0 !important; line-height: 1.1; }
.mailKakuninNaiyou2 br { display: none; }
.mailKakuninNaiyou2 span { white-space: normal !important; }
.mc-image img { float: left; max-width: 240px; margin: 0 14px 8px 0; border-radius: var(--crm-radius-ctl); }
.mc-actions form { display: inline-flex; }
</style>
@endsection

@section('js')
<script type="text/javascript" src="{{ asset('legacy/system/category3/js/jquery.colorbox.js') }}?v={{ filemtime(public_path('legacy/system/category3/js/jquery.colorbox.js')) }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/category3/js/testMail.js') }}"></script>
<script type="text/javascript">
$(document).ready(function() {
	//$active_ac: mailmag=1, anketo=8, mycoupon=7
	$("{{ $activeAc }}").accordion('option', 'active', 0);
	window.scroll(0,0);
});

function sendTestMail() {
	var conf = confirm("テスト{{ $toolName }}を送信してもよろしいですか?");

	if (conf) {
		var sendData = $("#testMailSendForm").serialize();
		$.ajax({
			type: "POST",
			url: "{{ route('legacy.promocion.inc.ajax_send_test_mail') }}",
			data: sendData,
			success: function(resp){
				alert(resp);
			}
		});
	}
}
</script>
@endsection

@section('content')
<x-ui.card :title="$toolName . '配信'">

@if ($error)
<x-ui.alert variant="danger">{{ $error }}</x-ui.alert>
@elseif (! $pastTime)
<p class="mb-4 font-semibold">以下の内容で配信してもよろしいですか？</p>

<table class="tableBox" id="mc-table">
  <tr>
    <th>{{ $toolName }}タイトル</th>
    <td>{{ $v('title') }}</td>
  </tr>
  <tr>
    <th>{{ $toolName }}内容<em>※</em></th>
    <td>
      <div class="mc-body">
        <div class="{{ $cssClass }} mc-raw">@if (! $deco){!! nl2br(e($v('naiyou'))) !!}@else{!! $dispBody !!}@endif</div>
        <div class="merumagaKakuninField mc-phone"><div class="{{ $cssClass }} mc-phone__screen">
        @if (! $deco){!! nl2br($preview) !!}@else{!! $preview !!}@endif
        </div></div>
      </div>
      <div class="mt-4"><x-ui.button id="testMail_btn" :value="'テスト' . $toolName . '配信'" icon="mail">テスト{{ $toolName }}配信</x-ui.button></div>
    </td>
  </tr>

  <tr>
    <th>送信者{{ $toolName }}アドレス</th>
    <td>{{ $fromMail }}</td>
  </tr>

@if (in_array($mailType, ['mail', 'follow', 'auto'], true))
  <tr>
    <th>画像</th>
    <td class="mc-image">
@if ($image && isset($image['p_type']))
<img src="{{ $image['url'] }}" alt="">
画像タイプ：<b>{{ $image['p_type'] }}</b><br>
画像サイズ：横<b>{{ $image['p_size_w'] }}</b>px、縦<b>{{ $image['p_size_h'] }}</b>px<br>
画像ファイルサイズ：<b>{{ $image['p_size_s'] }}</b>byte
@elseif ($image)
<img src="{{ $image['url'] }}" alt="">
@endif
	</td>
  </tr>
  <tr style="display:none">
	<th>画像リンク</th>
	<td>
		{{ $v('pic_link') }}
	</td>
  </tr>
@endif

  <tr>
    <th>振分条件</th>
    <td>{{ $v('search_display') }}</td>
  </tr>

@if ($v('get_coupon_text') !== '')
  <tr>
    <th>添付クーポン</th>
    <td>{{ $v('get_coupon_text') }}</td>
  </tr>
@elseif ($coupon)
  <tr>
    <th>添付クーポン</th>
	<td><span class="font-bold">{{ $coupon->title }}</span><br/>{!! nl2br(e(mb_strimwidth((string) $coupon->comment, 0, 100, '...'))) !!}</td>
  </tr>
@endif

@if (! str_contains($mailType, 'yoyaku') && ! str_contains($mailType, 'remdeco'))
  <tr>
    <th>例外顧客</th>
    <td>
@foreach ($excludedCustomers as $customer)
【{{ $customer->id }}】　{{ $customer->name }}　({{ $customer->email1 }})<br />
@endforeach
    </td>
  </tr>
@endif

  <tr>
    <th>フッター表記店舗</th>
    <td>{{ $shopNames[$v('tourokusya')] ?? '' }}</td>
  </tr>
  <tr>
    <th>備考</th>
    <td>{!! nl2br(e($v('bikou'))) !!}</td>
  </tr>

  <tr>
    <th>配信時間</th>
@if ($v('send_flg') === '1')
    <td>即時配信</td>
@else
    <td >{{ $sendDate }}</td>
@endif
  </tr>

</table>

<p class="mt-3 text-[13px] text-muted">※即時配信の場合は「配信する」ボタンを押すと取消はできませんのでご注意下さい。</p>
@else
<x-ui.alert variant="danger">時間指定に過去を設定することはできません。</x-ui.alert>
@endif

<div class="mc-actions mt-6 flex flex-wrap justify-end gap-2 border-t border-line pt-5">

@if ($update ?? false)
<form action="{{ $routes['edit'] }}" method="post">
@csrf
<x-ui.button type="submit" value="戻　　る" icon="chevron-left">戻る</x-ui.button>
<input name="back_flg" type="hidden" value="1">
{!! $hiddenFields($in, ['back_flg', 'flg']) !!}
<input type="hidden" name="flg" value="1">
</form>
@if (! $pastTime && ! $error)
<form action="{{ $routes['update'] }}" method="post">
@csrf
<x-ui.button variant="primary" type="submit" name="act" value="配信する" icon="check">配信する</x-ui.button>
<input type="hidden" name="mail_send_verify" id="mail_send_verify" value="{{ $verify }}" />
{!! $hiddenFields($in, ['flg', 'act', 'mail_send_verify']) !!}
<input type="hidden" name="flg" value="1">
</form>
@endif
@else
@if (! $pastTime)
<form action="{{ $routes['select'] }}" method="post">
@csrf
@if (! str_contains($mailType, 'follow') && ! str_contains($mailType, 'shukei') && ! str_contains($mailType, 'yoyaku') && ! str_contains($mailType, 'remdeco'))
<x-ui.button type="submit" value="抽出しなおす" icon="filter">抽出しなおす</x-ui.button>
@endif
<input name="back_flg" type="hidden" value="1" />
{!! $hiddenFields($in, array_merge(['back_flg', 'flg'], $imageFields)) !!}
<input type="hidden" name="flg" value="1" />
</form>
@endif

<form action="{{ $routes['create'] }}" method="post">
@csrf
<x-ui.button type="submit" value="文章を書き直す" icon="pencil">文章を書き直す</x-ui.button>
<input name="back_flg" type="hidden" value="1" />
{!! $hiddenFields($in, ['back_flg', 'flg']) !!}
<input type="hidden" name="flg" value="1" />
</form>

@if ($ok)
<form action="{{ $routes['store'] }}" method="post">
@csrf
<x-ui.button variant="primary" type="submit" name="act" value="配信する" icon="check">配信する</x-ui.button>
<input type="hidden" name="mail_send_verify" id="mail_send_verify" value="{{ $verify }}" />
{!! $hiddenFields($in, ['flg', 'act', 'mail_send_verify']) !!}
<input type="hidden" name="flg" value="1" />
</form>
@endif

@endif

</div>

<div>
<form id="testMailSendForm">
<input type="hidden" name="testTitle" id="testTitle" value="{{ $v('title') }}" />
<input type="hidden" name="testBody" id="testBody" value="{{ $v('naiyou') }}" />
<input type="hidden" name="testPic" id="testPic" value="{{ $image['p_name_s'] ?? '' }}" />
<input type="hidden" name="testPicShop" id="testPicShop" value="{{ $image ? ($staffShopCd ?? -1) : '' }}" />
<input type="hidden" name="testTourokusya" id="testTourokusya" value="{{ $v('tourokusya') }}" />
<input type="hidden" name="testType" id="testType" value="{{ $mailType }}" />
<input type="hidden" name="search_uniqid" id="search_uniqid" value="{{ $v('search_uniqid') }}" />
<input type="hidden" name="reigai_kaiin_cds" value="{{ $v('reigai_kaiin_cds') }}" />
<input type="hidden" name="testMail_cds" id="testMail_cds" value="" />
</form>
</div>

</x-ui.card>
@endsection
