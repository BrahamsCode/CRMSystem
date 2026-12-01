{{-- Legacy: system/category1/customer/karute_customer_search.php (顧客検索: selector de cliente para la カルテ).
     Variables:
       $searched       bool: hay búsqueda (act=up)
       $searchUniqid   id de la búsqueda guardada en sesión (paginación)
       $kensu, $page   表示件数 y página actual
       $itemMaxNo      número de 項目 de tb_koumoku del buscador (item_max_no)
       $total          clientes encontrados
       $customers      clientes de la página (tb_customer ORDER BY touroku_date DESC): cd, id, name, kojin_birth, zip, add, tel,
                       email1, mailmaga_flg, error_send_cnt
       $formContent    filtros de la búsqueda (escalares) que el legacy reenviaba en campos ocultos ($form_content)
       + las de partials/search_set1: $searchItems, $filters, $hiddenSearchMenus, $cellTag, $isMaster, $shopCd, $shopName, $shops,
         $areaCheckUi, $jobs, $customerGroups, $raitenDoukis, $terminalNos, $staffs, $raitenRanks, $kingakuRanks,
         $nameInputModeFlg, $applicationUseFlg --}}
@extends('layouts.legacy')

@section('menu', 'clientes')
@section('title', '顧客一覧・検索 - ' . app(\App\Services\Nucleo\LegacyUi::class)->siteName())

@section('css')
<link rel="stylesheet" type="text/css" href="{{ asset('legacy/system/plugin/myflexselect/myFlexSelect.css') }}" />
@endsection

@section('js')
<script type="text/javascript" src="{{ asset('legacy/system/plugin/myflexselect/myFlexSelect.js') }}"></script>


<script type="text/javascript">
$(document).ready(function() {
	$(".ac1").accordion({ collapsible: true , active: false});
	$(".ac2").accordion({ collapsible: true , active: false});
	$(".ac3").accordion({ collapsible: true , active: false});
	$(".ac4").accordion({ collapsible: true , active: false});
	$(".ac5").accordion({ collapsible: true , active: false});
	$(".ac6").accordion({ collapsible: true , active: false});
	$(".ac7").accordion({ collapsible: true , active: false});
	$(".ac8").accordion({ collapsible: true , active: false});

	$(".ac4").accordion('option', 'active', 0);


});
</script>


<script type="text/javascript">


//表示件数の制御

function kensuSet(parts){
	document.form_search.kensu.value = parts.value;
	document.form_search.submit();
}



</script>
@endsection

@php
    $pageUrl = fn (int $p) => route('admin.clientes.lookup', ['page' => $p, 'kensu' => $kensu, 'se_flg' => 1, 'act' => 'up', 'search_uniqid' => $searchUniqid]);
    $maxPage = $kensu ? (int) ceil($total / $kensu) : 0;
@endphp

@section('content')
<x-ui.card title="顧客検索">
<form method="post" name="form_search" id="form_search" action="{{ route('admin.clientes.lookup') }}">
@csrf

@include('admin.clientes.partials.search_set1')

<div class="flex flex-wrap items-center justify-center gap-3 pt-2">
<input type="hidden" name="item_max_no" value="{{ $itemMaxNo }}" />
<input type="hidden" name="act" value="up" id="act" />
<input type="hidden" name="kensu" id="kensu" value="{{ $kensu }}" />
<input type="hidden" name="se_flg" value="1" />
<input type="hidden" name="search_uniqid" value="{{ $searchUniqid }}" />
<x-ui.button variant="primary" type="submit" name="enter" id="enter" value="この条件で検索する" icon="search">この条件で検索する</x-ui.button>
</div>

</form>

@if ($searched)
<div class="mt-5 rounded-card border border-line bg-surface2 p-4">
<p><span class="font-heading text-2xl font-semibold text-accent-fg tnum">{{ $total }}</span>件見つかりました。</p>
</div>
@endif
</x-ui.card>

@if ($searched)
<x-ui.card title="顧客一覧" flush>
@if (count($customers) > 0)
@php
    $from = ($page - 1) * $kensu;
    $dispMaxKensu = min($from + $kensu, $total);
    // karute_new.php: alta de カルテ del cliente (admin.clientes.kartes.create, GET); sin ella, la URL legacy por POST
    $karuteNew = Route::has('admin.clientes.kartes.create');
@endphp
<x-slot:actions>
<label for="kensu_act" class="text-sm text-muted">表示件数</label>
<select name="kensu_act" id="kensu_act" class="selectBox" onchange="kensuSet(this)">
@for ($i = 1; $i <= 5; $i++)
<option value="{{ $i * 10 }}" @selected($kensu == $i * 10)>{{ $i * 10 }}</option>
@endfor
</select>
</x-slot:actions>

<p class="px-5 pt-4 text-sm font-semibold tnum">{{ $from + 1 }}件～{{ $dispMaxKensu }}件目/{{ $total }}件中</p>

<x-ui.table class="mt-3">
<x-slot:head><tr>
    <th scope="col"><span class="sr-only">No.</span></th>
    <th scope="col">ID</th>
    <th scope="col">名前<br />生年月日</th>
    <th scope="col">郵便番号<br />住所</th>
    <th scope="col">電話番号<br />メールアドレス</th>
    <th scope="col">メールマガジン配信有無</th>
    <th scope="col"><span class="sr-only">詳細</span></th>
</tr></x-slot:head>
@foreach ($customers as $kaiinRow => $kaiin)
<tr>
    <td class="tnum text-muted">{{ $from + 1 + $kaiinRow }}</td>
    <td class="tnum whitespace-nowrap">{{ $kaiin->id }}</td>
    <td class="whitespace-nowrap">{{ $kaiin->name }}<br /><small class="text-muted">@if ($kaiin->kojin_birth){{ $kaiin->kojin_birth }}@else---@endif</small></td>
    <td class="min-w-48">{{ $kaiin->zip }}<br />{{ $kaiin->add }}</td>
    <td class="whitespace-nowrap">@if ($kaiin->tel){{ $kaiin->tel }}@else---@endif<br />
    <span class="text-muted">{{ explode('@', (string) $kaiin->email1)[0] }}@...</span></td>
    <td class="whitespace-nowrap">{{ $kaiin->mailmaga_flg == '1' ? '○' : '×' }}<br /><small class="text-muted">送信エラー：{{ $kaiin->error_send_cnt }}回</small></td>
    <td class="text-right">
	<form method="{{ $karuteNew ? 'get' : 'post' }}" name="customer_detail{{ $kaiinRow }}" id="customer_detail{{ $kaiinRow }}" action="{{ $karuteNew ? route('admin.clientes.kartes.create', $kaiin->cd) : url('system/category1/customer/karute_new.php') }}">
		@unless ($karuteNew) @csrf @endunless
		<x-ui.button size="sm" type="submit" name="customer_detail" id="customer_detail" value="詳細">詳細</x-ui.button>
		{{-- 検索結果をinputのhiddenで格納しているものを受け渡し --}}
		@foreach ($formContent as $key => $val)
		<input type="hidden" name="{{ $key }}" value="{{ $val }}">
		@endforeach
		<input type="hidden" name="kaiin_cd" id="kaiin_cd" value="{{ $kaiin->cd }}" />
		<input type="hidden" name="page" id="page" value="{{ $page }}" />
		<input type="hidden" name="kensu" id="kensu" value="{{ $kensu }}" />
	</form>
    </td>
</tr>
@endforeach
</x-ui.table>

@if ($maxPage > 1)
<x-slot:footer>
<x-ui.pager :page="$page" :last="$maxPage" :window="5" :url="$pageUrl" />
</x-slot:footer>
@endif
@else
<x-ui.empty icon="search" title="該当する顧客がみつかりません。" />
@endif
</x-ui.card>
@endif
@endsection
