{{--
	メールマガジン基本情報 / QRコード情報 — legacy: system/category3/mail_mag/base.php, base_mailmaga.php, base_mycolle.php, base_point.php
	Variables (QrBaseInfo::forType): $type, $counts (null = sin メール会員登録状況), $hasShops, $appTitle,
	$appQrs (null = sin bloque de la app) y $mobileQrs (null = sin 携帯WEBマイページ), listas de ['name', 'query'];
	$info (QrBaseInfo) para la URL absoluta de data-qr_code.
	UI moderna (paso 1): x-ui.card/section/button; QR en tarjetas; mismos #print_button, #qr_print_pdf y qr_print_flg[] (data-name,
	data-qr_code). El JS lee la casilla con prop('checked') (antes attr; funcionaba igual por la capa de compatibilidad del
	jQuery compuesto, ver Doc/qa/jquery3-legacy.md).
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', 'メールマガジン基本情報 - ' . $siteName)

@section('css')
<style>
.qr-counts { display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 10px; margin: 0; }
.qr-counts > div { padding: 10px 14px; border: 1px solid var(--crm-line); border-radius: var(--crm-radius-ctl); background: var(--crm-surface-2); }
.qr-counts dt { font-size: 12px; color: var(--crm-muted); }
.qr-counts dd { margin: 2px 0 0; font-size: 20px; font-weight: 800; font-variant-numeric: tabular-nums; }
.qr-grid { display: flex; flex-wrap: wrap; gap: 12px; }
.qr-item { display: flex; width: 170px; flex-direction: column; align-items: center; gap: 6px; padding: 12px 10px; border: 1px solid var(--crm-line); border-radius: var(--crm-radius-card); background: var(--crm-surface); text-align: center; font-size: 12px; overflow-wrap: anywhere; }
.qr-item img { border-radius: 4px; background: #fff; }
.qr-item__foot { display: flex; align-items: center; gap: 8px; }
.qr-item input[name^=qr_print_flg] { width: 22px; height: 22px; accent-color: var(--crm-accent); cursor: pointer; }
</style>
@endsection

@section('js')
<script type="text/javascript"><!--

$(document).ready(function(){
	$(".ac1").accordion('option', 'active', 0);
});

--></script>
<script>
$(function(){

	$("#print_button").click(function(){

		$("#qr_print_pdf *").remove();

		$("input[name^=qr_print_flg\\[\\]]").each(function(){
			var in_html = "";
			if ( $(this).prop('checked') ) {
				in_html += "<input type='hidden' name='print_name[]' value='" + $(this).attr("data-name") + "'>";
				in_html += "<input type='hidden' name='qr_code[]' value='" + $(this).attr("data-qr_code") + "'>";
			}
			$("#qr_print_pdf").append( in_html );
		});

		$("#qr_print_pdf").submit();

	});

});
</script>
@endsection

@section('content')
@php
	$qrPath = \App\Services\Promotions\QrBaseInfo::QR_PATH;
	$downloadUrl = fn (array $qr) => route('admin.promocion.base.download', ['qr' => $qr['query'], 'name' => $qr['name']]);
@endphp
<x-ui.card title="QRコード情報">

@if ($counts !== null)
<x-ui.section title="メール会員登録状況" :level="3">
<dl class="qr-counts">
  <div><dt>パソコン</dt><dd>{{ $counts['pc'] }}</dd></div>
  <div><dt>DoCoMo</dt><dd>{{ $counts['docomo'] }}</dd></div>
  <div><dt>Au</dt><dd>{{ $counts['au'] }}</dd></div>
  <div><dt>Softbank</dt><dd>{{ $counts['softbank'] }}</dd></div>
  <div><dt>その他</dt><dd>{{ $counts['other'] }}</dd></div>
  <div><dt>総数</dt><dd>{{ $counts['total'] }}</dd></div>
</dl>
</x-ui.section>
@endif

@if ($hasShops)
<x-ui.section title="モバイルQRコード" :level="3" class="mt-6">
<div class="mb-4 flex justify-end">
	<x-ui.button variant="primary" id="print_button" icon="download">印刷</x-ui.button>
	<form action="{{ route('admin.promocion.base.qr-print') }}" method="post" id="qr_print_pdf" target="_blank"></form>
</div>

	@if ($appQrs !== null)
	<h4 class="mb-2 font-semibold">{{ $appTitle }}</h4>
	<div class="qr-grid mb-6">
		@foreach ($appQrs as $qr)
		<div class="qr-item">
			<span>{{ $qr['name'] }}</span>
			<img src="{{ $qrPath }}?{{ $qr['query'] }}" width="140" height="140" alt="" />
			<div class="qr-item__foot">
			<x-ui.button size="sm" onClick="location.href='{{ $downloadUrl($qr) }}'; return false;">ダウンロード</x-ui.button>
			<input
				type="checkbox"
				name="qr_print_flg[]"
				aria-label="印刷 {{ $qr['name'] }}"
				data-name="{{ $qr['name'] }}"
				data-qr_code="{{ $info->absoluteQrUrl($qr['query']) }}"
			>
			</div>
		</div>
		@endforeach
	</div>
	@endif

	@if ($mobileQrs !== null)
	<h4 class="mb-2 font-semibold">携帯WEBマイページ用の会員登録用QRコード</h4>
	<div class="qr-grid">
	@foreach ($mobileQrs as $qr)
	<div class="qr-item">
		<span>{{ $qr['name'] }}</span>
		<img src="{{ $qrPath }}?{{ $qr['query'] }}" width="140" height="140" alt="" />
		<div class="qr-item__foot">
		<x-ui.button size="sm" onClick="location.href='{{ $downloadUrl($qr) }}'; return false;">ダウンロード</x-ui.button>
		<input
			type="checkbox"
			name="qr_print_flg[]"
			aria-label="印刷 {{ $qr['name'] }}"
			data-name="{{ $qr['name'] }}"
			data-qr_code="{{ $info->absoluteQrUrl($qr['query']) }}"
		>
		</div>
	</div>
	@endforeach
	</div>
	@endif
</x-ui.section>
@endif
</x-ui.card>
@endsection
