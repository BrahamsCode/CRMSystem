{{-- Legacy: system/category1/customer/customer_list.php (顧客一覧・検索).
     Variables:
       $siteName                  nombre del sitio (para <title>)
       $addScripts                JS de personalización que el núcleo genera desde inc/head.php ($add_scripts); null si no hay
       $searched                  bool: hay búsqueda ejecutada (se_flg = 1 o act = up)
       $searchUniqid              id del buscador en sesión (multi-ventana)
       $kensu, $page              表示件数 (10…50) y página actual
       $filters                   array con los valores del buscador actual (incluye coupon_cd)
       $searchQuery               array de filtros actuales para la URL de los CSV
       $itemMaxNo                 número de項目 de tb_koumoku del buscador (item_max_no)
       $total                     clientes encontrados ($kaiin_sum_max)
       $carrierCounts             ['pc' => n, 'docomo' => n, 'au' => n, 'softbank' => n, 'unknown' => n] (mailmaga_email_type)
       $customers                 clientes de la página (tb_customer, ORDER BY cd DESC): 'cd', 'id', 'kanri_id', 'name', 'felica_no', 'raiten_count'
                                  (raiten_count: tb_raiten_rireki con disp_flg <> '9', solo la tienda de la sesión si no es master)
       $showRaitenColumns         bool: tb_base_system_child '来店履歴管理' activo (= $raitenHistoryEnabled)
       $aprintCsvEnabled          bool: tb_base_system_grandchild 'Aprint用CSV出力' activo (DM用CSV y LINE配信)
       $lineLinkedCustomerCount   clientes con LINE (スマトピ) dentro del filtro; 0 = sin botón LINE配信
       $domainSmatopiId           id スマトピ del dominio (Smatopi::getDomainSmatopiId) o null
       $shops                     tiendas tb_shop (disp_flg <> '9', orden cd): 'cd', 'kaishamei', 'name', … (buscador y diálogo LINE)
       $isTablet                  bool: navegador tablet (botón 詳細 con roid.popUp)
       + las de partials/search_set1, search_custom_set1, search_form_field, search_rireki_set1, search_kaikei_set1, search_method_set1:
         $searchItems, $hiddenSearchMenus, $cellTag, $isMaster, $shopCd, $shopName, $areaCheckUi, $jobs, $customerGroups,
         $raitenDoukis, $terminalNos, $staffs, $raitenRanks, $kingakuRanks, $nameInputModeFlg, $applicationUseFlg,
         $customSearchCategories, $yoyakuMenus, $raitenHistoryEnabled, $minYear, $kaikeiResource
--}}
@extends('layouts.legacy')

@section('menu', 'clientes')

@section('title', '顧客一覧・検索 - ' . ($siteName ?? ''))

@section('css')
<link rel="stylesheet" href="{{ asset('legacy/common/jquery-ui-1.11.4/jquery-ui.min.css') }}">
<link href="{{ asset('legacy/system/category3/css/colorbox.css') }}" rel="stylesheet" type="text/css" media="all" />
<link rel="stylesheet" type="text/css" href="{{ asset('legacy/system/plugin/ui-datepicker/ui.datepicker.css') }}" />
<link rel="stylesheet" type="text/css" href="{{ asset('legacy/system/plugin/myflexselect/myFlexSelect.css') }}" />

@endsection

@section('js')
<script type="text/javascript" src="{{ asset('legacy/system/category3/js/jquery.colorbox.js') }}?v={{ filemtime(public_path('legacy/system/category3/js/jquery.colorbox.js')) }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/plugin/ui-datepicker/ui.datepicker-ja.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/plugin/ui-datepicker/gcalendar-holidays.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/plugin/myflexselect/myFlexSelect.js') }}"></script>
<script src="{{ asset('legacy/system/category3/smatopi/js/smatopiCommon.js') }}?t=20230521140700"></script>
<script src="{{ asset('legacy/system/category3/smatopi/js/smatopiLine.js') }}"></script>
<script type="text/javascript">
$(document).ready(function() {
{{-- JS de personalización generado por el núcleo (inc/head.php $add_scripts), impreso sin escapar como en el legacy --}}
{!! $addScripts ?? '' !!}
	$(".ac1").accordion({ collapsible: true , active: false});
	$(".ac2").accordion({ collapsible: true , active: false});
	$(".ac3").accordion({ collapsible: true , active: false});
	$(".ac4").accordion({ collapsible: true , active: false});
	$(".ac5").accordion({ collapsible: true , active: false});
	$(".ac6").accordion({ collapsible: true , active: false});
	$(".ac7").accordion({ collapsible: true , active: false});
	$(".ac8").accordion({ collapsible: true , active: false});

	$(".ac1").accordion('option', 'active', 0);
});

//表示件数の制御

function kensuSet(parts){
	document.form_search.kensu.value = parts.value;
	document.form_search.submit();
}
</script>
@endsection

@section('content')
<x-ui.card title="顧客検索条件">
<form method="post" name="form_search" id="form_search" action="{{ route('admin.clientes.search') }}">
@csrf

@include('admin.clientes.partials.search_set1')

@include('admin.clientes.partials.search_custom_set1')

@include('admin.clientes.partials.search_rireki_set1')

@include('admin.clientes.partials.search_kaikei_set1')

{{-- POS会計検索 (inc/search_pos_kaikei_set1.php): POS fuera de alcance, no se incluye --}}

@include('admin.clientes.partials.search_method_set1')

<div class="flex flex-wrap items-center justify-center gap-3 pt-2">
<input type="hidden" name="item_max_no" value="{{ $itemMaxNo }}" />
<input type="hidden" name="act" value="up" id="act" />
<input type="hidden" name="kensu" id="kensu" value="{{ $kensu }}" />
<input type="hidden" name="se_flg" value="1" />
<input type="hidden" name="coupon_cd" value="{{ $filters['coupon_cd'] ?? '' }}" />
<input type="hidden" name="search_uniqid" value="{{ $searchUniqid }}" />
<x-ui.button variant="primary" type="submit" name="enter" value="この条件で検索する" icon="search">この条件で検索する</x-ui.button>
<x-ui.button variant="ghost" :href="route('admin.clientes.index')">検索条件クリア</x-ui.button>
</div>

</form>
@if ($searched)
@php
    $exportParams = ['search_uniqid' => $searchUniqid] + ($searchQuery ?? []);
@endphp

<div class="mt-5 flex flex-wrap items-center gap-3 rounded-card border border-line bg-surface2 p-4">
<p class="mr-auto"><span class="font-heading text-2xl font-semibold text-accent-fg tnum">{{ $total }}</span>件見つかりました。</p>

{{-- この条件で配信する: pantalla de alta de メール配信 de promoción (legacy category3/mail_mag/mail_new.php) --}}
@can('kengen', [1005, 2])
<form action="{{ route('admin.promocion.mail.create') }}" method="get">
<input type="hidden" name="item_max_no" value="{{ $itemMaxNo }}" />
<input type="hidden" name="act" value="up" />
<input type="hidden" name="search_uniqid" value="{{ $searchUniqid }}" />
<x-ui.button size="sm" type="submit" name="enter" value="この条件で配信する" icon="mail">この条件で配信する</x-ui.button>
</form>
@endcan

@if ($total > 0)
	{{-- CSV出力の権限 --}}
	@can('kengen', [1002, 1])
<x-ui.button size="sm" icon="download" value="この条件でCSV出力する" :onclick="'location.href=' . \Illuminate\Support\Js::from(route('admin.clientes.export', ['format' => 'standard'] + $exportParams))">この条件でCSV出力する</x-ui.button>

		{{-- 2013.01.09 Aprint連携用CSV出力 (DM用CSV) --}}
		@if ($aprintCsvEnabled)
<x-ui.button size="sm" icon="download" value="DM用CSV出力" :onclick="'location.href=' . \Illuminate\Support\Js::from(route('admin.clientes.export', ['format' => 'ex02'] + $exportParams))">DM用CSV出力</x-ui.button>
			@if ($lineLinkedCustomerCount > 0)
<x-ui.button size="sm" id="smatopiLineBtn" icon="share" value="LINE配信">LINE配信</x-ui.button>
			@endif
		@endif
	@endcan
@endif
</div>
@endif
</x-ui.card>


{{-- Como el legacy, el bloque 顧客一覧 solo se pinta tras buscar (se_flg=1 o act=up) --}}
@if ($searched)
@php
    $from = max(0, ($page - 1) * $kensu);
    $dispLastKen = min($from + $kensu, $total);
    $maxPage = $kensu ? (int) ceil($total / $kensu) : 0;
@endphp
<x-ui.card id="customerSearchList" title="顧客一覧" flush>
@if ($total > 0)
<x-slot:actions>
<label for="kensu_act" class="text-sm text-muted">表示件数</label>
<select name="kensu_act" id="kensu_act" class="selectBox" onchange="kensuSet(this)">
@for ($i = 1; $i <= 5; $i++)
<option value="{{ $i * 10 }}" @selected($kensu == $i * 10)>{{ $i * 10 }}</option>
@endfor
</select>
</x-slot:actions>

<p class="px-5 pt-4 text-sm text-muted"><span class="font-semibold text-ink tnum">{{ $from + 1 }}件～{{ $dispLastKen }}件目/{{ $total }}件中</span>
内訳（PC：{{ $carrierCounts['pc'] }}件 DoCoMo：{{ $carrierCounts['docomo'] }}件 au：{{ $carrierCounts['au'] }}件 SoftBank：{{ $carrierCounts['softbank'] }}件 未判別：{{ $carrierCounts['unknown'] }}件）</p>

<x-ui.table empty="該当する顧客がみつかりません。" class="mt-3">
<x-slot:head><tr>
	<th scope="col">会員番号</th>
	<th scope="col">管理番号</th>
	<th scope="col">名前</th>
@if ($showRaitenColumns)
	<th scope="col">端末登録有無</th>
	<x-ui.th numeric>来店回数</x-ui.th>
@endif
	<th scope="col"><span class="sr-only">詳細</span></th>
</tr></x-slot:head>
@foreach ($customers as $customer)
<tr>
	<td class="tnum whitespace-nowrap">{{ $customer['id'] }}</td>
	<td class="whitespace-nowrap">{{ $customer['kanri_id'] }}</td>
	<td class="whitespace-nowrap">{{ $customer['name'] }}</td>
@if ($showRaitenColumns)
	<td class="whitespace-nowrap">@if ($customer['felica_no'])<x-ui.badge variant="info">端末登録有</x-ui.badge>@else<x-ui.badge>端末登録無</x-ui.badge>@endif</td>
	<td class="is-num tnum whitespace-nowrap">@if (($customer['raiten_count'] ?? 0) > 0){{ $customer['raiten_count'] }} 回@endif</td>
@endif
	<td class="text-right">
@can('kengen', [1001, 1])
@php
    // 2011.12.1 tablet用にボタンスクリプトを分岐
    $shousaiUrl = route('admin.clientes.show', [$customer['cd'], 'wintype' => 'no_headers']);
    $shousaiJs = $isTablet
        ? 'roid.popUp(' . \Illuminate\Support\Js::from($shousaiUrl) . ')'
        : 'javascript:window.open(' . \Illuminate\Support\Js::from($shousaiUrl) . ", 'mywindow1', 'width=970, height=550, menubar=no, toolbar=no, scrollbars=yes');";
@endphp
<x-ui.button size="sm" value="詳細" :onclick="$shousaiJs">詳細</x-ui.button>
@endcan
	</td>
</tr>
@endforeach
</x-ui.table>

@if ($maxPage > 1)
<x-slot:footer>
<x-ui.pager :page="$page" :last="$maxPage" :window="5" :url="fn ($p) => route('admin.clientes.index', ['page' => $p, 'kensu' => $kensu, 'se_flg' => 1, 'search_uniqid' => $searchUniqid])" />
</x-slot:footer>
@endif
@else
<x-ui.empty icon="search" title="該当する顧客がみつかりません。" />
@endif
</x-ui.card>
@endif

{{-- Fuera de #container en el legacy: diálogo LINE配信 (lo maneja smatopiLine.js; envía a /system/category3/smatopi/ajax_smatopiLine.php) --}}
<div id="smatopiLineDialog" class="hidden p-5">
	<form id="smatopiLineForm" class="grid gap-4">
		@csrf {{-- smatopiLine.js envía el formulario completo (FormData): así lleva el token --}}
		<input type="hidden" id="domainSmatopiId" name="domainSmatopiId" value="{{ $domainSmatopiId ?? '' }}" />
		<x-ui.field label="店舗" for="smatopiLineShopCd">
			<select name="shopCd" id="smatopiLineShopCd" class="ui-select">
				<option value="">選択してください。</option>
			@foreach ($shops as $shop)
				<option value="{{ $shop['cd'] }}">{{ ($shop['name'] ?? '') . ' - ' . ($domainSmatopiId ?? '') . sprintf('%02d', $shop['cd']) }}</option>
			@endforeach
			</select>
		</x-ui.field>
		<section id="smatopiLineInputSection" class="hidden space-y-4">
			<x-ui.field label="タイトル" for="smatopiLineTitle" help="※ユーザーには表示されません">
				<input type="text" name="message_title" id="smatopiLineTitle" value="" class="ui-input" placeholder="入力してください">
			</x-ui.field>
			<x-ui.field label="メッセージ" for="smatopiLineText">
				<textarea name="text" id="smatopiLineText" class="ui-textarea h-[100px] resize-none" placeholder="入力してください"></textarea>
			</x-ui.field>
			<x-ui.field label="画像" for="image"><input type="file" name="image" id="image" /></x-ui.field>
			<x-ui.field label="動画" for="movie"><input type="file" name="movie" id="movie" /></x-ui.field>
			<x-ui.field label="動画サムネイル" for="thumbnail"><input type="file" name="thumbnail" id="thumbnail" /></x-ui.field>
			<x-ui.field label="クーポン" for="couponId"><select id="couponId" name="coupon_id" class="ui-select"></select></x-ui.field>
		</section>
		<input type="hidden" name="token" value="{{ $searchUniqid }}" />
		<input type="hidden" name="act" value="sendMessage" />
	</form>
</div>
@endsection
