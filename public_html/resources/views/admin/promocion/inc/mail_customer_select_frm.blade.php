{{--
	発行条件選択 (振分配信条件抽出) común a todas las familias de envío
	— legacy: system/category3/inc/mail_customer_select_frm.php
	(envoltorios: mail_mag|decomail|auto|follow|reminder|push/*_customer_select.php,
	 anketo/anketo_form_issue.php, mycoupon/mycoupon_mail_customer_select.php)

	Variables:
	  $menu, $mailType, $title, $mode, $activeAc       las del envoltorio legacy
	  $selectAction                                    URL de esta misma pantalla (form_search)
	  $issueAction                                     URL del paso siguiente (*_new o push_new)
	  $searchFormPartial                               parcial de S2 con los bloques de búsqueda de clientes
	                                                   (search_set1, カスタマイズ検索, search_rireki_set1,
	                                                    search_kaikei_set1, search_method_set1); POS fuera de alcance
	  $searchUniqid, $result (null o counts: total, pc, docomo, au, softbank, other)
	  $carry                                           campos ocultos que se arrastran (coupon_cd, hakkou_cd, back_flg…)
	UI moderna (paso 1): x-ui.card. 「この条件の会員一覧を見る」 abre mail_mag/customer_list en un x-ui.modal con iframe (antes
	ventana $pop de popupwindow-1.8.js, cuya hoja /system/css/popupwindow.css ya no se carga). Los bloques de búsqueda son de S2.
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', $title . ' ' . $mode . ' - ' . $siteName)

@section('css')
<link href="{{ asset('legacy/system/category3/css/colorbox.css') }}" rel="stylesheet" type="text/css" media="all" />
<link rel="stylesheet" type="text/css" href="{{ asset('legacy/system/plugin/ui-datepicker/ui.datepicker.css') }}" />
<link rel="stylesheet" type="text/css" href="{{ asset('legacy/system/plugin/myflexselect/myFlexSelect.css') }}" />
<style>
.cs-result { display: flex; flex-wrap: wrap; align-items: baseline; gap: 4px 18px; }
.cs-result .attention { color: var(--crm-accent-soft-fg); font-size: 22px; font-weight: 800; font-variant-numeric: tabular-nums; }
.cs-result__total .attention { font-size: 30px; }
.cs-search { overflow-x: auto; }
.cs-search fieldset { min-width: 0; }
.cs-frame { display: block; width: 100%; height: min(70vh, 620px); border: 0; border-radius: var(--crm-radius-ctl); background: var(--crm-surface); }
</style>
@endsection

@section('js')
<script type="text/javascript" src="{{ asset('legacy/system/category3/js/jquery.colorbox.js') }}?v={{ filemtime(public_path('legacy/system/category3/js/jquery.colorbox.js')) }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/plugin/ui-datepicker/ui.datepicker-ja.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/plugin/ui-datepicker/gcalendar-holidays.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/plugin/myflexselect/myFlexSelect.js') }}"></script>
<script type="text/javascript">
$(document).ready(function() {
	//$active_ac: mailmag=1, anketo=8, mycoupon=7
	$("{{ $activeAc }}").accordion('option', 'active', 0);
	window.scroll(0,0);
});
</script>
@endsection

@section('content')
<x-ui.card title="振分配信条件抽出">
<form method="post" name="form_search" id="form_search" class="form" action="{{ $selectAction }}">
@csrf

{{-- Los bloques de S2 (tablas tableBox9) aún no son responsive: scroll propio para que la página no se ensanche --}}
<div class="cs-search">
@include($searchFormPartial)
</div>

<div class="mt-5 flex flex-wrap justify-end gap-2 border-t border-line pt-4">
<input type="hidden" name="act" value="up" id="act" />
<input type="hidden" name="se_flg" value="1" />
@foreach ($carry as $name => $value)
<input type="hidden" name="{{ $name }}" value="{{ $value }}" />
@endforeach
<input type="hidden" name="search_uniqid" value="{{ $searchUniqid }}" />
<x-ui.button variant="primary" type="submit" name="enter" value="この条件で検索する" icon="search">この条件で検索する</x-ui.button>
</div>

</form>
</x-ui.card>

@if ($result)
<x-ui.card>
<div class="cs-result">
	<p class="cs-result__total"><span class="text3L attention">{{ $result['total'] }}</span>件見つかりました。</p>
	<p class="text-[13.5px] text-muted">パソコン：<span class="text3L attention">{{ $result['pc'] }}</span>件　DoCoMo：<span class="text3L attention">{{ $result['docomo'] }}</span>件　AU：<span class="text3L attention">{{ $result['au'] }}</span>件　Softbank：<span class="text3L attention">{{ $result['softbank'] }}</span>件　その他：<span class="text3L attention">{{ $result['other'] }}</span>件</p>
</div>
<x-slot:footer>
	@if ($result['total'] > 0)
	<x-ui.button name="enter" value="この条件の会員一覧を見る" icon="users" x-data x-on:click="const f = document.getElementById('cs-kaiin-frame'); if (! f.src) f.src = f.dataset.src; $dispatch('open-modal', 'cs-kaiin')">この条件の会員一覧を見る</x-ui.button>
	@endif
	<form name="form_issue" action="{{ $issueAction }}" method="post">
	@csrf
	@foreach ($carry as $name => $value)
	<input type="hidden" name="{{ $name }}" value="{{ $value }}" />
	@endforeach
	<input type="hidden" name="act" value="up" />
	<input type="hidden" name="search_uniqid" value="{{ $searchUniqid }}" />
	<x-ui.button variant="primary" type="submit" name="enter" value="この条件で配信する" iconRight="arrow-right">この条件で配信する</x-ui.button>
	</form>
</x-slot:footer>
</x-ui.card>

@if ($result['total'] > 0)
<x-ui.modal name="cs-kaiin" title="顧客一覧" size="lg">
<iframe id="cs-kaiin-frame" class="cs-frame" title="顧客一覧" data-src="{{ route('admin.promocion.mail.customers', ['search_uniqid' => $searchUniqid]) }}"></iframe>
</x-ui.modal>
@endif
@endif
@endsection
