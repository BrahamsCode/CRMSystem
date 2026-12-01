{{-- Legacy: system/category3/reservation/reserve_customer_search.php (予約新規登録: 顧客一覧・検索).
     Variables:
       $searched       bool: hay búsqueda guardada (act=up o search_uniqid)
       $searchUniqid   id de la búsqueda en sesión (paginación y botón 予約)
       $kensu, $page   表示件数 y página
       $itemMaxNo      número de 項目 de tb_koumoku del buscador (item_max_no)
       $total          clientes encontrados
       $customers      clientes de la página (tb_customer ORDER BY touroku_date DESC): cd, id, kanri_id, name
       $siteName       nombre del sitio (<title>)
       + las de CustomerSearchForm::viewData() para partials/search_set1, search_custom_set1 y search_rireki_set1 --}}
@extends('layouts.legacy')

@section('menu', 'promocion')
@section('title', '顧客一覧・検索 - ' . $siteName)

@section('css')
<link rel="stylesheet" type="text/css" href="{{ asset('legacy/system/plugin/myflexselect/myFlexSelect.css') }}" />
@endsection

@section('js')
<script type="text/javascript" src="{{ asset('legacy/system/plugin/myflexselect/myFlexSelect.js') }}"></script>
<script type="text/javascript">

$(document).ready(function() {
	$(".ac5").accordion({ collapsible: true , active: false});
	$(".ac5").accordion('option', 'active', 0);
	window.scroll(0,0);

});

//表示件数の制御
function kensuSet(parts){
	document.form_search.kensu.value = parts.value;
	document.form_search.submit();
}

</script>
@endsection

@php
    $pageUrl = fn (int $p) => route('admin.reservas.simple.customer-search', ['page' => $p, 'kensu' => $kensu, 'search_uniqid' => $searchUniqid]);
    $maxPage = $kensu ? (int) ceil($total / $kensu) : 0;
@endphp

@section('content')
<x-ui.card title="顧客検索">
<form method="post" name="form_search" id="form_search" action="{{ route('admin.reservas.simple.customer-search') }}">
@csrf

@include('admin.clientes.partials.search_set1')

@include('admin.clientes.partials.search_custom_set1')

@include('admin.clientes.partials.search_rireki_set1')

<div class="flex flex-wrap items-center justify-center gap-3 pt-2">
<input type="hidden" name="item_max_no" value="{{ $itemMaxNo }}" />
<input type="hidden" name="act" value="up" id="act" />
<input type="hidden" name="kensu" id="kensu" value="{{ $kensu }}" />
<input type="hidden" name="se_flg" value="1" />
<input type="hidden" name="search_uniqid" value="{{ $searchUniqid }}" />
<x-ui.button variant="primary" type="submit" name="enter" id="enter" value="この条件で検索する" icon="search">この条件で検索する</x-ui.button>
</div>

</form>
<form method="post" class="mt-3 flex justify-center" action="{{ route('admin.reservas.simple.create') }}">
@csrf
<x-ui.button type="submit" value="非会員の予約" icon="user-plus">非会員の予約</x-ui.button>
<input type="hidden" name="mitouroku" value="mitouroku" />
<input type="hidden" name="act" value="new" />
</form>
</x-ui.card>

@if ($searched)
<x-ui.card title="顧客一覧" flush>
@if ($total > 0)
@php
    $from = ($page - 1) * $kensu;
    $dispLastKen = min($from + $kensu, $total);
@endphp
<x-slot:actions>
<label for="kensu_act" class="text-sm text-muted">表示件数</label>
<select name="kensu_act" id="kensu_act" class="selectBox" onchange="kensuSet(this)">
@for ($i = 1; $i <= 5; $i++)
<option value="{{ $i * 10 }}" @selected($kensu == $i * 10)>{{ $i * 10 }}</option>
@endfor
</select>
</x-slot:actions>

<p class="px-5 pt-4 text-sm font-semibold tnum">{{ $from + 1 }}件～{{ $dispLastKen }}件目/{{ $total }}件中</p>

<x-ui.table class="mt-3">
<x-slot:head><tr>
    <th scope="col"><span class="sr-only">No.</span></th>
    <th scope="col">会員番号</th>
    <th scope="col">管理番号</th>
    <th scope="col">名前</th>
    <th scope="col"><span class="sr-only">予約</span></th>
</tr></x-slot:head>
@foreach ($customers as $tbRow => $customer)
<tr>
    <td class="tnum text-muted">{{ $from + 1 + $tbRow }}</td>
    <td class="tnum whitespace-nowrap">{{ $customer->id }}</td>
    <td class="whitespace-nowrap">{{ $customer->kanri_id }}</td>
    <td class="whitespace-nowrap">{{ $customer->name }}</td>
    <td class="text-right">
	<form method="post" name="customer_detail{{ $tbRow }}" id="customer_detail{{ $tbRow }}" action="{{ route('admin.reservas.simple.create') }}">
		@csrf
		<x-ui.button size="sm" variant="primary" type="submit" name="customer_detail" id="customer_detail" value="予約">予約</x-ui.button>
		<input type="hidden" name="kaiin_cd" id="kaiin_cd" value="{{ $customer->cd }}" />
		<input type="hidden" name="page" id="page" value="{{ $page }}" />
		<input type="hidden" name="kensu" id="kensu" value="{{ $kensu }}" />
		<input type="hidden" name="search_uniqid" value="{{ $searchUniqid }}" />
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
